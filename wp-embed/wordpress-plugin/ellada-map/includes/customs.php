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
