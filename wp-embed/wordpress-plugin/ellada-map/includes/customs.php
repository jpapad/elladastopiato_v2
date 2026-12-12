<?php
/**
 * Ήθη & έθιμα (1.61.0).
 *
 *   ACF πεδίο `customs` στους τόπους (ellada_location). Μορφή — ένα έθιμο ανά μπλοκ:
 *     # Τίτλος | Γιορτή | Τόπος | Πηγή
 *     Παράγραφος…
 *
 *     Παράγραφος…
 *   (Γιορτή, Τόπος, Πηγή προαιρετικά. Νέο έθιμο = νέα γραμμή που αρχίζει με «# ».)
 *
 *   Εμφάνιση: ενότητα «Ήθη & έθιμα» (#ethima) στις σελίδες τόπων v5 (όχι στις σελίδες οικισμών)
 *   και λωρίδα «Έθιμα των γιορτών» στις συλλογές με θέμα Χριστούγεννα / Πάσχα.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'acf/init',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		acf_add_local_field_group(
			array(
				'key'        => 'group_ellada_customs',
				'title'      => 'Ήθη & έθιμα',
				'menu_order' => 20,
				'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ellada_location' ) ) ),
				'fields'     => array(
					array(
						'key'          => 'field_ellada_customs',
						'label'        => 'Έθιμα',
						'name'         => 'customs',
						'type'         => 'textarea',
						'rows'         => 12,
						'new_lines'    => '',
						'instructions' => 'Κάθε έθιμο αρχίζει με γραμμή «# Τίτλος | Γιορτή | Τόπος | Πηγή» και ακολουθούν παράγραφοι χωρισμένες με κενή γραμμή. Κείμενα ξαναγραμμένα με δικά μας λόγια.',
						'placeholder'  => "# Η Καλή Χέρα | Πρωτοχρονιά | Χανιά | Ήθη και έθιμα, εκδόσεις Μύρτος\nΑνήμερα την Πρωτοχρονιά τα παιδιά…",
					),
				),
			)
		);
	}
);

/** Τα έθιμα ενός τόπου: [ [title, feast, place, source, paras[]] … ]. */
function ellada_customs( $id ) {
	$raw = trim( str_replace( "\r", '', (string) get_post_meta( $id, 'customs', true ) ) );
	if ( '' === $raw ) {
		return array();
	}
	$out = array();
	foreach ( preg_split( '/^#\s+/m', "\n" . $raw ) as $blk ) {
		$blk = trim( $blk );
		if ( '' === $blk ) {
			continue;
		}
		$lines = explode( "\n", $blk, 2 );
		$head  = array_map( 'trim', explode( '|', $lines[0] ) );
		$paras = array_values( array_filter( array_map( fn( $p ) => trim( preg_replace( '/\s*\n\s*/u', ' ', $p ) ), preg_split( '/\n\s*\n/', $lines[1] ?? '' ) ) ) );
		if ( '' === $head[0] || ! $paras ) {
			continue;
		}
		$out[] = array(
			'title'  => $head[0],
			'feast'  => $head[1] ?? '',
			'place'  => $head[2] ?? '',
			'source' => $head[3] ?? '',
			'paras'  => $paras,
		);
	}
	return $out;
}

/** Ενότητα «Ήθη & έθιμα» της σελίδας τόπου. */
function ellada_customs_section( $id ) {
	$list = ellada_customs( $id );
	if ( ! $list ) {
		return '';
	}
	$cards = '';
	foreach ( $list as $i => $c ) {
		$hid    = 'cu-h-' . $i;
		$cards .= '<article class="cu-card" aria-labelledby="' . $hid . '"><p class="cu-card__tags">'
			. ( $c['feast'] ? '<span class="cu-tag">' . esc_html( $c['feast'] ) . '</span>' : '' )
			. ( $c['place'] ? '<span class="cu-place">' . esc_html( $c['place'] ) . '</span>' : '' ) . '</p>'
			. '<h3 class="cu-card__h" id="' . $hid . '">' . esc_html( $c['title'] ) . '</h3><div class="cu-card__text">';
		foreach ( $c['paras'] as $p ) {
			$cards .= '<p>' . esc_html( $p ) . '</p>';
		}
		$cards .= '</div>' . ( $c['source'] ? '<p class="cu-src">Πηγή: ' . esc_html( $c['source'] ) . ' · ξαναγραμμένο από εμάς</p>' : '' ) . '</article>';
	}
	return '<section class="r5-wrap r5-sec cu-sec" id="ethima"><p class="r5-eyebrow">Παράδοση</p><h2 class="r5-h">Ήθη <span>&amp; έθιμα</span></h2>'
		. '<div class="cu-grid' . ( 1 === count( $list ) ? ' is-one' : '' ) . '">' . $cards . '</div></section>';
}

/* Στις σελίδες τόπων v5: μετά την «πρόοδο» (ή μετά το «Πότε & πώς» στον πλήρη οδηγό). */
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( 'ellada_guide_hero' !== $tag || ! is_string( $out ) || false === strpos( $out, 'r5-' ) ) {
			return $out;
		}
		$id = function_exists( 'ellada_ctx_id' ) ? ellada_ctx_id( (array) $attr ) : get_the_ID();
		if ( function_exists( 'ellada_a5_mode' ) && 'place' === ellada_a5_mode( $id ) ) {
			return $out;
		}
		$sec = ellada_customs_section( $id );
		if ( '' === $sec ) {
			return $out;
		}
		$rep = str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $sec );
		foreach ( array(
			'#(<section class="r5-sec is-sand f5-when" id="pote">.*?</div></section>)#su' => '$1' . $rep,
			'#(<section class="r5-wrap r5-sec r5-prog-sec">.*?</section>)#su' => '$1' . $rep,
			'#(<section class="r5-sec is-sand" id="fagito">)#u'               => $rep . '$1',
		) as $re => $to ) {
			$new = preg_replace( $re, $to, $out, 1, $n );
			if ( $n ) {
				// Κουμπί στη λωρίδα πλοήγησης του πλήρους οδηγού.
				return preg_replace( '#(<nav class="r5-wrap f5-nav"[^>]*><ul>.*?)(<li><a href="\#fagito">)#su', '$1<li><a href="#ethima">Έθιμα</a></li>$2', $new, 1 );
			}
		}
		return $out . $sec;
	},
	20,
	3
);

/** Λέξεις-κλειδιά γιορτών ανά θέμα συλλογής. */
function ellada_customs_theme_feasts() {
	return array(
		'christmas' => array( 'χριστούγ', 'πρωτοχρον', 'φώτα', 'θεοφάν', 'δωδεκαήμερ', 'αϊ-βασίλ', 'άγιου βασιλείου', 'παραμονή' ),
		'easter'    => array( 'πάσχα', 'λαμπρή', 'μεγάλη εβδομάδα', 'μεγάλη παρασκευή', 'ανάσταση', 'λαζάρ' ),
	);
}

/** Όλα τα έθιμα (από όλους τους τόπους) που ταιριάζουν σε ένα θέμα. */
function ellada_customs_for_theme( $theme ) {
	$keys = ellada_customs_theme_feasts()[ $theme ] ?? array();
	if ( ! $keys ) {
		return array();
	}
	$ids = get_posts(
		array(
			'post_type'      => 'ellada_location',
			'post_status'    => 'publish',
			'posts_per_page' => 60,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => array( array( 'key' => 'customs', 'value' => '', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	$out = array();
	foreach ( $ids as $lid ) {
		foreach ( ellada_customs( $lid ) as $c ) {
			$f = mb_strtolower( $c['feast'] . ' ' . $c['title'] );
			foreach ( $keys as $k ) {
				if ( false !== mb_strpos( $f, $k ) ) {
					$c['loc'] = $lid;
					$out[]    = $c;
					break;
				}
			}
		}
	}
	return $out;
}

/* Λωρίδα «Έθιμα των γιορτών» κάτω από τις συνταγές της συλλογής. */
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( 'ellada_cards' !== $tag || 'collection' !== ( $attr['source'] ?? '' ) || ! is_singular( 'ellada_collection' ) ) {
			return $out;
		}
		$theme = (string) get_post_meta( get_queried_object_id(), 'theme', true );
		$theme = function_exists( 'ellada_select_value' ) ? ellada_select_value( $theme ) : $theme;
		$list  = ellada_customs_for_theme( $theme );
		if ( ! $list ) {
			return $out;
		}
		$cards = '';
		foreach ( $list as $c ) {
			$place  = $c['place'] ? $c['place'] : get_the_title( $c['loc'] );
			$txt    = wp_trim_words( $c['paras'][0], 28, '…' );
			$cards .= '<li class="cu-mini"><a href="' . esc_url( get_permalink( $c['loc'] ) . '#ethima' ) . '"><span class="cu-mini__tags">'
				. ( $c['feast'] ? '<span class="cu-tag">' . esc_html( $c['feast'] ) . '</span>' : '' ) . '<span class="cu-place">' . esc_html( $place ) . '</span></span>'
				. '<strong class="cu-mini__h">' . esc_html( $c['title'] ) . '</strong><span class="cu-mini__t">' . esc_html( $txt ) . '</span>'
				. '<em class="cu-mini__more">Διαβάστε το έθιμο <span aria-hidden="true">→</span></em></a></li>';
		}
		return $out . '<section class="cu-strip" aria-labelledby="cu-strip-h"><p class="cu-strip__eyebrow">Παράδοση</p><h2 class="cu-strip__h" id="cu-strip-h">Έθιμα <span>των γιορτών</span></h2>'
			. '<p class="cu-strip__lead">Πέρα από το τραπέζι: πώς υποδέχονται τις γιορτές σε κάθε γωνιά της Ελλάδας.</p><ul class="cu-minis">' . $cards . '</ul></section>';
	},
	20,
	3
);

/* ═════════════ 1.62.0: έθιμα σε όλο το site (flag `customs_v2`, προβολή ?ellada_demo=ethima) ═════════════
 *   (α) σελίδα «Ήθη & έθιμα» (/ethima/, [ellada_customs_page]) — ανά γιορτή, φίλτρα, όσο είναι κλειστό → 302 στην αρχική
 *   (β) αρχική: «Έθιμο των ημερών» μέσα στην κάρτα «Αυτές τις μέρες»
 *   (γ) συνταγή: «Ένα έθιμο από τον τόπο της» μετά τα κουτάκια (ιστορία/τόπος)
 *   (δ) /odigos/: λωρίδα «Ήθη & έθιμα» πριν από το «Προτείνετε έναν τόπο»
 */

function ellada_customs_demo() {
	return ! is_admin() && isset( $_GET['ellada_demo'] ) && 'ethima' === $_GET['ellada_demo']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function ellada_customs_v2() {
	return ellada_customs_demo() || ( function_exists( 'ellada_feature' ) && ellada_feature( 'customs_v2' ) );
}

/** Στην προβολή οι σύνδεσμοι κρατούν το ?ellada_demo=ethima. */
function ellada_customs_link( $url ) {
	return ellada_customs_demo() ? add_query_arg( 'ellada_demo', 'ethima', $url ) : $url;
}

function ellada_customs_page_url( $anchor = '' ) {
	$p = get_page_by_path( 'ethima' );
	return $p ? ellada_customs_link( get_permalink( $p ) ) . $anchor : '';
}

/** Ημερολόγιο γιορτών: [λέξη-κλειδί, ετικέτα, μήνας-μέρα, slug]. Σειρά = σειρά της σελίδας. */
function ellada_customs_calendar() {
	return array(
		array( 'βαρβάρ', 'Της Αγίας Βαρβάρας', '12-04', 'agia-varvara' ),
		array( 'νικολά', 'Του Αγίου Νικολάου', '12-06', 'agios-nikolaos' ),
		array( 'χριστούγ', 'Χριστούγεννα', '12-25', 'xristougenna' ),
		array( 'πρωτοχρον', 'Πρωτοχρονιά', '01-01', 'protoxronia' ),
		array( 'φώτα', 'Φώτα', '01-06', 'fota' ),
		array( 'θεοφάν', 'Φώτα', '01-06', 'fota' ),
		array( 'δωδεκαήμερ', 'Δωδεκαήμερο', '12-25', 'dodekaimero' ),
		array( 'απόκρ', 'Απόκριες', '', 'apokries' ),
		array( 'καθαρά', 'Καθαρά Δευτέρα', '', 'kathara-deftera' ),
		array( 'πάσχα', 'Πάσχα', '', 'pasxa' ),
		array( 'λαμπρή', 'Πάσχα', '', 'pasxa' ),
	);
}

/** Η γιορτή ενός εθίμου: [index, ετικέτα, μήνας-μέρα, slug]. */
function ellada_customs_feast( $c ) {
	$f = mb_strtolower( $c['feast'] );
	foreach ( ellada_customs_calendar() as $i => $row ) {
		if ( '' !== $f && false !== mb_strpos( $f, $row[0] ) ) {
			return array( $i, $row[1], $row[2], $row[3] );
		}
	}
	return array( 99, $c['feast'] ? $c['feast'] : 'Όλο τον χρόνο', '', 'alla' );
}

/** Όλα τα έθιμα του site (δημοσιευμένοι τόποι), με τόπο και περιφέρεια. */
function ellada_customs_all() {
	static $all = null;
	if ( null !== $all ) {
		return $all;
	}
	$all = array();
	$ids = get_posts(
		array(
			'post_type'      => 'ellada_location',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => 'customs', 'value' => '', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	foreach ( $ids as $lid ) {
		$ctx    = function_exists( 'ellada_guide_ctx' ) ? ellada_guide_ctx( $lid ) : array( 'region' => '' );
		$rpage  = ( ! empty( $ctx['region'] ) && function_exists( 'ellada_guide_page' ) ) ? ellada_guide_page( 'region', $ctx['region'] ) : 0;
		$region = $rpage ? get_the_title( $rpage ) : (string) ( $ctx['region'] ?? '' );
		foreach ( ellada_customs( $lid ) as $i => $c ) {
			$c['loc']    = $lid;
			$c['idx']    = $i;
			$c['region'] = $region;
			$c['fe']     = ellada_customs_feast( $c );
			if ( '' === $c['place'] ) {
				$c['place'] = get_the_title( $lid );
			}
			$all[] = $c;
		}
	}
	return $all;
}

function ellada_customs_url( $c ) {
	return ellada_customs_link( get_permalink( $c['loc'] ) ) . '#ethima';
}

/** Η πρώτη πρόταση μιας παραγράφου (≤ ~32 λέξεις). */
function ellada_customs_teaser( $c, $words = 30 ) {
	$p = $c['paras'][0];
	if ( preg_match( '/^(.{40,}?[.!;])\s/u', $p, $m ) && mb_strlen( $m[1] ) < 260 ) {
		return $m[1];
	}
	return wp_trim_words( $p, $words, '…' );
}

/** Μικρή κάρτα (ίδια με της συλλογής). */
function ellada_customs_mini( $c, $words = 28 ) {
	return '<li class="cu-mini"><a href="' . esc_url( ellada_customs_url( $c ) ) . '"><span class="cu-mini__tags"><span class="cu-tag">' . esc_html( $c['fe'][1] ) . '</span><span class="cu-place">' . esc_html( $c['place'] ) . '</span></span>'
		. '<strong class="cu-mini__h">' . esc_html( $c['title'] ) . '</strong><span class="cu-mini__t">' . esc_html( wp_trim_words( $c['paras'][0], $words, '…' ) ) . '</span>'
		. '<em class="cu-mini__more">Διαβάστε το έθιμο <span aria-hidden="true">→</span></em></a></li>';
}

/** Τα έθιμα της πιο κοντινής γιορτής (μέσα σε 45 μέρες· γιορτή που μόλις πέρασε μετρά για 1 μέρα). */
function ellada_customs_upcoming() {
	$now  = current_datetime()->setTime( 0, 0 );
	$best = array();
	$min  = 46;
	foreach ( ellada_customs_all() as $c ) {
		if ( '' === $c['fe'][2] ) {
			continue;
		}
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $now->format( 'Y' ) . '-' . $c['fe'][2], $now->getTimezone() );
		if ( $d < $now->modify( '-1 day' ) ) {
			$d = $d->modify( '+1 year' );
		}
		$days = (int) $now->diff( $d )->format( '%r%a' );
		if ( $days < $min ) {
			$min  = $days;
			$best = array( $c );
		} elseif ( $days === $min ) {
			$best[] = $c;
		}
	}
	return $best;
}

/* (α) Η σελίδα */
add_shortcode(
	'ellada_customs_page',
	function () {
		if ( ! ellada_customs_v2() ) {
			return '';
		}
		ellada_front_style();
		$all = ellada_customs_all();
		usort( $all, fn( $a, $b ) => array( $a['fe'][0], $a['place'] ) <=> array( $b['fe'][0], $b['place'] ) );
		$groups = array();
		foreach ( $all as $c ) {
			$groups[ $c['fe'][3] ]['label']   = $c['fe'][1];
			$groups[ $c['fe'][3] ]['items'][] = $c;
		}
		$places  = count( array_unique( array_column( $all, 'loc' ) ) );
		$regions = count( array_filter( array_unique( array_column( $all, 'region' ) ) ) );
		$chips   = '<li><button type="button" class="cu-chip" aria-pressed="true" data-f="">Όλες</button></li>';
		$body    = '';
		foreach ( $groups as $slug => $g ) {
			$chips .= '<li><button type="button" class="cu-chip" aria-pressed="false" data-f="' . esc_attr( $slug ) . '">' . esc_html( $g['label'] ) . ' <span>' . count( $g['items'] ) . '</span></button></li>';
			$cards  = '';
			foreach ( $g['items'] as $k => $c ) {
				$hid    = 'cup-' . $slug . '-' . $k;
				$more   = count( $c['paras'] ) > 1;
				$cards .= '<article class="cu-card cu-pcard" aria-labelledby="' . $hid . '"><p class="cu-card__tags"><span class="cu-place">' . esc_html( $c['place'] ) . '</span>' . ( $c['region'] && $c['region'] !== $c['place'] ? '<span class="cu-reg">' . esc_html( $c['region'] ) . '</span>' : '' ) . '</p>'
					. '<h3 class="cu-card__h" id="' . $hid . '">' . esc_html( $c['title'] ) . '</h3><div class="cu-card__text"><p>' . esc_html( $c['paras'][0] ) . '</p>';
				if ( $more ) {
					$cards .= '<details class="cu-more"><summary>Όλο το έθιμο</summary>';
					foreach ( array_slice( $c['paras'], 1 ) as $p ) {
						$cards .= '<p>' . esc_html( $p ) . '</p>';
					}
					$cards .= '</details>';
				}
				$cards .= '</div><p class="cu-pcard__foot"><a href="' . esc_url( ellada_customs_url( $c ) ) . '">Στη σελίδα: ' . esc_html( get_the_title( $c['loc'] ) ) . ' <span aria-hidden="true">→</span></a>'
					. ( $c['source'] ? '<span class="cu-src">Πηγή: ' . esc_html( $c['source'] ) . '</span>' : '' ) . '</p></article>';
			}
			$body .= '<section class="cu-group" id="' . esc_attr( $slug ) . '" data-f="' . esc_attr( $slug ) . '"><h2 class="cu-group__h">' . esc_html( $g['label'] ) . ' <span>' . esc_html( sprintf( 1 === count( $g['items'] ) ? '%d έθιμο' : '%d έθιμα', count( $g['items'] ) ) ) . '</span></h2><div class="cu-grid">' . $cards . '</div></section>';
		}
		$contact = get_page_by_path( 'epikoinonia' );
		$curl    = $contact ? add_query_arg( 'thema', 'topos', get_permalink( $contact ) ) : '';
		$js      = "(function(){var w=document.querySelector('.cu-page');if(!w)return;var b=w.querySelectorAll('.cu-chip'),g=w.querySelectorAll('.cu-group');b.forEach(function(x){x.addEventListener('click',function(){var f=x.getAttribute('data-f');b.forEach(function(y){y.setAttribute('aria-pressed',y===x?'true':'false')});g.forEach(function(s){s.hidden=!!f&&s.getAttribute('data-f')!==f})})})})();";
		return '<div class="cu-page"><header class="cu-hero"><p class="cu-hero__eyebrow">Παράδοση</p><h1 class="cu-hero__h">Ήθη <span>&amp; έθιμα</span></h1>'
			. '<p class="cu-hero__lead">Πώς υποδέχεται κάθε τόπος τις γιορτές του: φωτιές, ψωμιά, ποδαρικά και ευχές που περνούν από γενιά σε γενιά.</p>'
			. '<p class="cu-hero__nums"><span><b>' . count( $all ) . '</b> έθιμα</span><span><b>' . $places . '</b> τόποι</span><span><b>' . $regions . '</b> περιφέρειες</span></p></header>'
			. '<nav class="cu-chips" aria-label="Γιορτές"><ul>' . $chips . '</ul></nav>' . $body
			. ( $curl ? '<aside class="cu-ask"><div><h2>Ξέρετε ένα έθιμο του τόπου σας;</h2><p>Ένα τραγούδι, ένα γλυκό, μια ευχή που λέγεται μόνο στο χωριό σας. Γράψτε μας και θα μπει στον οδηγό.</p></div><a href="' . esc_url( $curl ) . '">Στείλτε το έθιμο <span aria-hidden="true">→</span></a></aside>' : '' )
			. '</div><script>' . $js . '</script>';
	}
);

/* Η σελίδα όσο είναι κλειστό το flag: 302 στην αρχική· noindex και εκτός sitemap μέχρι να ανοίξει. */
add_action(
	'template_redirect',
	function () {
		if ( is_page( 'ethima' ) && ! ellada_customs_v2() && ! current_user_can( 'edit_pages' ) ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}
	}
);
add_filter(
	'wp_robots',
	function ( $r ) {
		if ( is_page( 'ethima' ) && ellada_customs_demo() ) {
			$r['noindex'] = true;
		}
		return $r;
	}
);
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $type ) {
		if ( 'page' === $type && ! ( function_exists( 'ellada_feature' ) && ellada_feature( 'customs_v2' ) ) ) {
			$p = get_page_by_path( 'ethima' );
			if ( $p ) {
				$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), array( $p->ID ) );
			}
		}
		return $args;
	},
	10,
	2
);
add_filter(
	'ellada_meta_data',
	function ( $d ) {
		if ( is_page( 'ethima' ) ) {
			$d['description'] = 'Τα έθιμα των γιορτών σε κάθε γωνιά της Ελλάδας: οι φωτιές της Φλώρινας, το χριστόψωμο της Κρήτης, η Καλή Χέρα των Χανίων και πολλά ακόμα.';
		}
		return $d;
	},
	20
);

/* (β) Αρχική: «Έθιμο των ημερών» στην κάρτα «Αυτές τις μέρες». */
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag ) {
		if ( 'ellada_season' !== $tag || ! is_front_page() || ! ellada_customs_v2() || false === strpos( $out, 'class="h3s-occ"' ) ) {
			return $out;
		}
		$list = ellada_customs_upcoming();
		if ( ! $list ) {
			return $out;
		}
		$c     = $list[ crc32( current_datetime()->format( 'Y-m-d' ) ) % count( $list ) ];
		$all   = ellada_customs_page_url();
		$block = '<div class="cu-home"><p class="cu-home__k"><span aria-hidden="true">✦</span> Έθιμο των ημερών · ' . esc_html( $c['place'] ) . '</p>'
			. '<a class="cu-home__a" href="' . esc_url( ellada_customs_url( $c ) ) . '"><strong>' . esc_html( $c['title'] ) . '</strong><span>' . esc_html( ellada_customs_teaser( $c ) ) . '</span></a>'
			. ( $all && count( ellada_customs_all() ) > 1 ? '<a class="cu-home__all" href="' . esc_url( $all ) . '">Όλα τα έθιμα (' . count( ellada_customs_all() ) . ') <span aria-hidden="true">→</span></a>' : '' ) . '</div>';
		$rep   = str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $block );
		$new   = preg_replace( '#(<div class="h3s-occ">.*?)(<div class="h3s-btns">)#su', '$1' . $rep . '$2', $out, 1, $n );
		return $n ? $new : preg_replace( '#(<div class="h3s-occ">.*?</p>)(</div>)#su', '$1' . $rep . '$2', $out, 1 );
	},
	22,
	2
);

/** Τα έθιμα του τόπου μιας συνταγής (ο τόπος, ο νομός, η περιφέρεια) — πρώτα όσα ταιριάζουν στις περιστάσεις της. */
function ellada_customs_for_recipe( $rid ) {
	$loc = (int) get_post_meta( $rid, 'location', true );
	if ( ! $loc || ! function_exists( 'ellada_guide_ctx' ) ) {
		return array();
	}
	$ctx   = ellada_guide_ctx( $loc );
	$chain = array_filter( array( $loc, ellada_guide_page( 'prefecture', $ctx['pref'] ), ellada_guide_page( 'region', $ctx['region'] ) ) );
	$occ   = wp_get_post_terms( $rid, 'recipe_occasion', array( 'fields' => 'names' ) );
	$occ   = is_wp_error( $occ ) ? '' : mb_strtolower( implode( ' ', $occ ) );
	$out   = array();
	foreach ( ellada_customs_all() as $c ) {
		$rank = array_search( $c['loc'], array_values( array_unique( $chain ) ), true );
		if ( false === $rank ) {
			continue;
		}
		$hit   = $occ && false !== mb_strpos( $occ, mb_substr( mb_strtolower( $c['fe'][1] ), 0, 6 ) );
		$out[] = array( ( $hit ? 0 : 10 ) + $rank, $c );
	}
	usort( $out, fn( $a, $b ) => $a[0] <=> $b[0] );
	return array_column( $out, 1 );
}

/* (γ) Συνταγή: μετά τα κουτάκια ιστορίας/τόπου. */
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( 'ellada_recipe_extras' !== $tag || ! is_singular( 'ellada_recipe' ) || ! ellada_customs_v2() ) {
			return $out;
		}
		$rid  = function_exists( 'ellada_ctx_id' ) ? ellada_ctx_id( (array) $attr ) : get_the_ID();
		$list = ellada_customs_for_recipe( $rid );
		if ( ! $list ) {
			return $out;
		}
		$c    = $list[0];
		$box  = '<aside class="cu-rbox" aria-labelledby="cu-rbox-h"><div class="cu-rbox__in"><p class="cu-rbox__k">Ένα έθιμο από τον τόπο της · ' . esc_html( $c['place'] ) . '</p>'
			. '<h2 class="cu-rbox__h" id="cu-rbox-h">' . esc_html( $c['title'] ) . '</h2><p class="cu-rbox__t">' . esc_html( $c['paras'][0] ) . '</p>'
			. '<p class="cu-rbox__links"><a href="' . esc_url( ellada_customs_url( $c ) ) . '">Διαβάστε όλο το έθιμο <span aria-hidden="true">→</span></a>'
			. ( ellada_customs_page_url() ? '<a class="is-quiet" href="' . esc_url( ellada_customs_page_url() ) . '">Όλα τα έθιμα</a>' : '' ) . '</p></div>'
			. '<span class="cu-rbox__tag">' . esc_html( $c['fe'][1] ) . '</span></aside>';
		$pos  = strpos( $out, '<div class="ellada-gallery' );
		return false === $pos ? $out . $box : substr_replace( $out, $box, $pos, 0 );
	},
	120,
	3
);

/* (δ) /odigos/: λωρίδα πριν από το «Προτείνετε έναν τόπο». */
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag ) {
		if ( 'ellada_guide_hub2' !== $tag || ! is_string( $out ) || ! ellada_customs_v2() ) {
			return $out;
		}
		$all = ellada_customs_all();
		if ( ! $all ) {
			return $out;
		}
		$up   = ellada_customs_upcoming();
		$rest = array_filter( $all, fn( $c ) => ! in_array( $c, $up, true ) );
		$seed = crc32( current_datetime()->format( 'Y-m-d' ) );
		usort( $rest, fn( $a, $b ) => crc32( $seed . $a['title'] ) <=> crc32( $seed . $b['title'] ) );
		$pick  = array_slice( array_merge( $up, $rest ), 0, 4 );
		$cards = '';
		foreach ( $pick as $c ) {
			$cards .= ellada_customs_mini( $c, 22 );
		}
		$page  = ellada_customs_page_url();
		$strip = '<section class="g4-sec cu-g4"><div class="ellada-ghub__wrap"><div class="cu-strip is-odigos"><div class="cu-strip__top"><div><p class="cu-strip__eyebrow">Παράδοση</p><h2 class="cu-strip__h">Ήθη <span>&amp; έθιμα</span></h2>'
			. '<p class="cu-strip__lead">Οι τόποι δεν είναι μόνο τοπία και πιάτα. Είναι και οι γιορτές τους.</p></div>'
			. ( $page ? '<a class="cu-strip__all" href="' . esc_url( $page ) . '">Όλα τα έθιμα (' . count( $all ) . ') <span aria-hidden="true">→</span></a>' : '' ) . '</div><ul class="cu-minis">' . $cards . '</ul></div></div></section>';
		$pos   = strpos( $out, '<section class="g4-sec is-cta">' );
		return false === $pos ? $out . $strip : substr_replace( $out, $strip, $pos, 0 );
	},
	30,
	2
);

/* Η σελίδα έχει δικό της H1 στο hero — χωρίς τον τίτλο του θέματος. */
add_filter(
	'hello_elementor_page_title',
	function ( $show ) {
		return is_page( 'ethima' ) ? false : $show;
	}
);
