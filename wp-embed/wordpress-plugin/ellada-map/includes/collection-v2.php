<?php
/**
 * 1.64.0 — Σελίδα συλλογής v2 (flag `coll_v2`, προβολή ?ellada_demo=coll2).
 * Σχέδιο: καμβάς WzZJPH8cCrAbZuDWtdzxdu, πίνακες «Συλλογή «Χριστουγεννιάτικο τραπέζι»».
 *
 * Το template 120 δεν αλλάζει: το `[ellada_cards source=collection]` τυπώνει όλη τη σελίδα,
 * το `body.ellada-cv2` κρύβει τον παλιό τίτλο/εισαγωγή/κείμενο, και το κρυφό H1 του Elementor γίνεται <p hidden>.
 * Ενότητες: hero με κολάζ + αριθμούς · χάρτης «Ένα τραπέζι, όλη η Ελλάδα» · φίλτρα · μενού 01–03 (Για αρχή/Κυρίως/Γλυκά)
 * · «Τι ετοιμάζεται από πριν» (μόνο Χριστούγεννα) · έθιμα ανά γιορτή · «Έρχονται…» (πρόχειρα της περίστασης) · CTA.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

function ellada_cv2_demo() {
	return ! is_admin() && isset( $_GET['ellada_demo'] ) && 'coll2' === $_GET['ellada_demo']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function ellada_cv2_on() {
	if ( is_admin() || ! is_singular( 'ellada_collection' ) ) {
		return false;
	}
	return ellada_cv2_demo() || ( function_exists( 'ellada_feature' ) && ellada_feature( 'coll_v2' ) );
}

function ellada_cv2_theme( $cid ) {
	$t = (string) get_post_meta( $cid, 'theme', true );
	return function_exists( 'ellada_select_value' ) ? (string) ellada_select_value( $t ) : $t;
}

/** Οι συνταγές της συλλογής, με τη σειρά της. */
function ellada_cv2_ids( $cid ) {
	static $cache = array();
	if ( ! isset( $cache[ $cid ] ) ) {
		$cache[ $cid ] = function_exists( 'ellada_recipe_query_args' )
			? array_map( 'intval', wp_list_pluck( ( new WP_Query( ellada_recipe_query_args( 'collection', $cid, 60 ) ) )->posts, 'ID' ) )
			: array();
	}
	return $cache[ $cid ];
}

function ellada_cv2_short_region( $r ) {
	$m = array(
		'Ανατολική Μακεδονία και Θράκη' => 'Α. Μακεδονία & Θράκη',
		'Κεντρική Μακεδονία'            => 'Κ. Μακεδονία',
		'Δυτική Μακεδονία'              => 'Δ. Μακεδονία',
		'Βόρειο Αιγαίο'                 => 'Β. Αιγαίο',
		'Νότιο Αιγαίο'                  => 'Ν. Αιγαίο',
		'Ιόνια Νησιά'                   => 'Ιόνια',
		'Δυτική Ελλάδα'                 => 'Δ. Ελλάδα',
		'Κεντρική Ελλάδα'               => 'Στ. Ελλάδα',
	);
	return $m[ $r ] ?? $r;
}

/** «Πηχτή Σάμου» → «Πηχτή», «Λαλάγγια της Μάνης» → «Λαλάγγια». */
function ellada_cv2_dish( $title ) {
	$t = preg_replace( '/ (της|του|των) \S+$/u', '', $title );
	$w = explode( ' ', $t );
	if ( count( $w ) === 2 && preg_match( '/(ης|ής|ου|ού|ας|άς|ων|ών)$/u', $w[1] ) ) {
		$t = $w[0];
	}
	return $t;
}

/** Στοιχεία κάθε συνταγής για κάρτες, φίλτρα και χάρτη. */
function ellada_cv2_data( $id ) {
	$cats   = wp_list_pluck( get_the_terms( $id, 'recipe_category' ) ?: array(), 'slug' );
	$course = in_array( 'glyka', $cats, true ) ? 'glyko' : ( in_array( 'kyrios', $cats, true ) ? 'kyrio' : 'arxi' );
	$diff   = array( 'easy' => 1, 'medium' => 2, 'hard' => 3 )[ ellada_select_value( get_post_meta( $id, 'difficulty', true ) ) ] ?? 0;
	$total  = (int) get_post_meta( $id, 'prep_time', true ) + (int) get_post_meta( $id, 'cook_time', true );
	$rest   = function_exists( 'ellada_rest' ) ? ellada_rest( $id ) : null;
	$region = function_exists( 'ellada_recipe_region' ) ? (string) ellada_recipe_region( $id ) : (string) get_post_meta( $id, '_ellada_region', true );
	$loc    = (int) get_post_meta( $id, 'location', true );
	$place  = $loc ? get_the_title( $loc ) : '';
	if ( '' === $place || $place === $region ) {
		$place = ellada_cv2_short_region( $region );
	}
	$occ = wp_list_pluck( get_the_terms( $id, 'recipe_occasion' ) ?: array(), 'slug' );
	return array(
		'id'     => $id,
		'title'  => get_the_title( $id ),
		'url'    => get_permalink( $id ),
		'course' => $course,
		'diff'   => $diff,
		'total'  => $total,
		'rest'   => $rest ? (int) $rest['min'] : 0,
		'time'   => function_exists( 'ellada_h3_time' ) ? ellada_h3_time( $id ) : ellada_minutes( $total ),
		'region' => $region,
		'place'  => $place,
		'desc'   => trim( (string) get_post_meta( $id, 'short_description', true ) ),
		'thumb'  => (int) get_post_thumbnail_id( $id ),
		'ny'     => in_array( 'protoxronia', $occ, true ) && ! in_array( 'xristougenna', $occ, true ),
	);
}

function ellada_cv2_dots( $n ) {
	$o = '';
	for ( $i = 1; $i <= 3; $i++ ) {
		$o .= '<i' . ( $i <= $n ? ' class="is-on"' : '' ) . '></i>';
	}
	return '<span class="cv2-dots" aria-hidden="true">' . $o . '</span>';
}

function ellada_cv2_meta( $r ) {
	$diffs = array( 1 => 'Εύκολη', 2 => 'Μέτρια', 3 => 'Απαιτητική' );
	$time  = esc_html( $r['time'] );
	if ( false !== mb_strpos( $time, ' + ' ) ) {
		list( $a, $b ) = explode( ' + ', $time, 2 );
		$time          = $a . ' <span class="cv2-rest">+ ' . $b . '</span>';
	}
	return '<span class="cv2-time"><span aria-hidden="true">⏱</span> ' . $time . '</span>'
		. ( $r['diff'] ? '<span class="cv2-diff">' . ellada_cv2_dots( $r['diff'] ) . esc_html( $diffs[ $r['diff'] ] ) . '</span>' : '' );
}

function ellada_cv2_img( $r, $size, $sizes, $eager = false ) {
	if ( ! $r['thumb'] ) {
		return '<span class="cv2-ph" aria-hidden="true"></span>';
	}
	return wp_get_attachment_image(
		$r['thumb'],
		$size,
		false,
		array(
			'class'         => 'cv2-img',
			'loading'       => $eager ? 'eager' : 'lazy',
			'fetchpriority' => $eager ? 'high' : 'auto',
			'sizes'         => $sizes,
			'alt'           => '',
		)
	);
}

function ellada_cv2_attrs( $r ) {
	return sprintf( ' data-c="%s" data-d="%d" data-t="%d" data-a="%d" data-r="%s"', esc_attr( $r['course'] ), $r['diff'], $r['total'], $r['rest'] > 0 ? 1 : 0, esc_attr( $r['region'] ) );
}

function ellada_cv2_rib( $r, $xmas ) {
	if ( ! $xmas ) {
		return '';
	}
	$star = function_exists( 'ellada_xmas_svg' ) ? ellada_xmas_svg( 'star' ) : '✦';
	return '<span class="cv2-rib">' . $star . ( $r['ny'] ? 'Πρωτοχρονιά' : 'Χριστούγεννα' ) . '</span>';
}

function ellada_cv2_fav( $r ) {
	return '<button type="button" class="cv2-fav" data-cv2-fav="' . (int) $r['id'] . '" aria-pressed="false" aria-label="Αποθήκευση: ' . esc_attr( $r['title'] ) . '"><span aria-hidden="true">♡</span></button>';
}

/** Κανονική κάρτα (κινητό: γραμμή με φωτογραφία αριστερά). */
function ellada_cv2_card( $r, $xmas, $wide = false ) {
	return '<article class="cv2-card' . ( $wide ? ' is-wide' : '' ) . '"' . ellada_cv2_attrs( $r ) . '>'
		. '<div class="cv2-media">' . ellada_cv2_img( $r, 'medium_large', $wide ? '(max-width: 767px) 112px, 280px' : '(max-width: 767px) 112px, (max-width: 1100px) 45vw, 380px' ) . ellada_cv2_rib( $r, $xmas ) . '<span class="cv2-place">' . esc_html( $r['place'] ) . '</span></div>'
		. '<div class="cv2-body"><span class="cv2-eyebrow">' . esc_html( $r['place'] ) . '</span><h3 class="cv2-title"><a href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['title'] ) . '</a></h3>'
		. ( $wide && $r['desc'] ? '<p class="cv2-desc">' . esc_html( $r['desc'] ) . '</p>' : '' )
		. '<p class="cv2-meta">' . ellada_cv2_meta( $r ) . '</p></div>' . ellada_cv2_fav( $r ) . '</article>';
}

/** Η μεγάλη κάρτα του κυρίως («Το πιάτο της γιορτής»). */
function ellada_cv2_big( $r, $xmas ) {
	$diffs = array( 1 => 'Εύκολη', 2 => 'Μέτρια', 3 => 'Απαιτητική' );
	$star  = function_exists( 'ellada_xmas_svg' ) ? ellada_xmas_svg( 'star' ) : '✦';
	return '<article class="cv2-big"' . ellada_cv2_attrs( $r ) . '>' . ellada_cv2_img( $r, 'large', '(max-width: 767px) 100vw, 1200px' )
		. '<span class="cv2-big__shade" aria-hidden="true"></span><div class="cv2-big__body">'
		. '<span class="cv2-big__tag">' . $star . ( $xmas ? 'Το πιάτο της γιορτής' : 'Το πιάτο της συλλογής' ) . '</span>'
		. '<h3 class="cv2-big__title"><a href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['title'] ) . '</a></h3>'
		. ( $r['desc'] ? '<p class="cv2-big__desc">' . esc_html( $r['desc'] ) . '</p>' : '' )
		. '<p class="cv2-big__meta">⏱ ' . esc_html( $r['time'] ) . ( $r['diff'] ? ' · ' . esc_html( $diffs[ $r['diff'] ] ) : '' ) . ( $r['region'] ? ' · ' . esc_html( ellada_cv2_short_region( $r['region'] ) ) : '' ) . '</p>'
		. '<span class="cv2-big__btn" aria-hidden="true">Δείτε τη συνταγή →</span></div>' . ellada_cv2_fav( $r ) . '</article>';
}

/** Χάρτης περιφερειών με τον αριθμό συνταγών σε καθεμία. */
function ellada_cv2_map( $counts ) {
	$mini = function_exists( 'ellada_regions_mini' ) ? ellada_regions_mini() : array();
	if ( empty( $mini['regions'] ) ) {
		return '';
	}
	$paths = '';
	$marks = '';
	$nudge = array( 'Ανατολική Μακεδονία και Θράκη' => array( 4, 2 ), 'Κεντρική Μακεδονία' => array( -6, 4 ), 'Ιόνια Νησιά' => array( -6, 10 ), 'Βόρειο Αιγαίο' => array( 4, 10 ), 'Πελοπόννησος' => array( 0, 6 ) );
	foreach ( $mini['regions'] as $name => $d ) {
		$on     = isset( $counts[ $name ] );
		$paths .= '<path d="' . esc_attr( $d ) . '"' . ( $on ? ' class="is-on"' : '' ) . '/>';
		if ( ! $on ) {
			continue;
		}
		preg_match_all( '/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $d, $m );
		$xs = array_map( 'floatval', $m[1] );
		$ys = array_map( 'floatval', $m[2] );
		if ( ! $xs ) {
			continue;
		}
		$x      = ( min( $xs ) + max( $xs ) ) / 2 + ( $nudge[ $name ][0] ?? 0 );
		$y      = ( min( $ys ) + max( $ys ) ) / 2 + ( $nudge[ $name ][1] ?? 0 );
		$marks .= sprintf( '<g class="cv2-mapn"><circle cx="%.1f" cy="%.1f" r="8"/><text x="%.1f" y="%.1f" text-anchor="middle">%d</text></g>', $x, $y, $x, $y + 3.6, $counts[ $name ] );
	}
	return '<svg class="cv2-map__svg" viewBox="' . esc_attr( $mini['viewBox'] ?? '0 0 300 260' ) . '" role="img" aria-label="Χάρτης: πόσες συνταγές έχει κάθε περιφέρεια">' . $paths . $marks . '</svg>';
}

/** Πλάνο «Τι ετοιμάζεται από πριν» για το χριστουγεννιάτικο τραπέζι: [τίτλος, ημερομηνία, [[slugs, κείμενο]…]]. */
function ellada_cv2_plan() {
	return array(
		array( '2 μέρες πριν', '23 Δεκ.', array( array( array( 'agriogourouno-salmi' ), 'στη μαρινάδα (24 ώρες)' ), array( array( 'giaprakia-kozanis', 'sarmades-kastorias' ), 'βρείτε λάχανο τουρσί' ) ) ),
		array( 'Παραμονή', '24 Δεκ.', array( array( array( 'pixti-samou' ), 'στο ψυγείο να πήξει (6 ώρες)' ), array( array( 'bampo-thrakis' ), 'μούλιασμα των εντέρων (8 ώρες)' ), array( array( 'zakynthini-xristougenniatiki-kouloura', 'lalaggia-manis' ), 'κρατάνε μέρες' ) ) ),
		array( 'Ανήμερα το πρωί', '25 Δεκ.', array( array( array( 'msoura-melissoxoriou' ), 'στον φούρνο από νωρίς (7 ώρες)' ), array( array( 'agriogourouno-salmi' ), 'σιγομαγείρεμα' ) ) ),
		array( 'Στο τραπέζι', 'μεσημέρι', array( array( array( 'spargana-zagoriou' ), 'φρέσκα, την ώρα του γλυκού' ) ) ),
	);
}

function ellada_cv2_plan_html( $by_slug ) {
	$cols = '';
	foreach ( ellada_cv2_plan() as $i => $step ) {
		$items = '';
		foreach ( $step[2] as $it ) {
			$rs = array_values( array_filter( array_map( fn( $s ) => $by_slug[ $s ] ?? null, $it[0] ) ) );
			if ( ! $rs ) {
				continue;
			}
			$names  = implode( ' & ', array_map( fn( $r ) => '<a href="' . esc_url( $r['url'] ) . '">' . esc_html( ellada_cv2_dish( $r['title'] ) ) . '</a>', $rs ) );
			$items .= '<li class="cv2-plan__it">' . ( $rs[0]['thumb'] ? wp_get_attachment_image( $rs[0]['thumb'], 'thumbnail', false, array( 'class' => 'cv2-plan__img', 'loading' => 'lazy', 'alt' => '' ) ) : '' )
				. '<span>' . $names . ': ' . esc_html( $it[1] ) . '</span></li>';
		}
		if ( $items ) {
			$cols .= '<li class="cv2-plan__col' . ( 2 === $i ? ' is-day' : '' ) . '"><p class="cv2-plan__h"><span class="cv2-plan__dot" aria-hidden="true"></span><strong>' . esc_html( $step[0] ) . '</strong> <span>' . esc_html( $step[1] ) . '</span></p><ul>' . $items . '</ul></li>';
		}
	}
	if ( ! $cols ) {
		return '';
	}
	return '<section class="cv2-wrap cv2-sec" aria-labelledby="cv2-plan-h"><div class="cv2-plan"><div class="cv2-plan__head"><div><p class="cv2-eyebrow-s">Οργάνωση</p><h2 class="cv2-h2" id="cv2-plan-h">Τι ετοιμάζεται από πριν</h2>'
		. '<p class="cv2-sub">Από τους χρόνους αναμονής των συνταγών: τι ξεκινά μέρες πριν και τι γίνεται τελευταία στιγμή.</p></div>'
		. '<button type="button" class="cv2-plan__print" data-cv2-print><span aria-hidden="true">🖨</span> Εκτύπωση πλάνου</button></div><ol class="cv2-plan__cols">' . $cols . '</ol></div></section>';
}

/** Έθιμα της περίστασης, ομαδοποιημένα ανά γιορτή με τη σειρά του ημερολογίου. */
function ellada_cv2_customs_html( $theme, $dark = true ) {
	if ( ! function_exists( 'ellada_customs_for_theme' ) ) {
		return array( '', 0 );
	}
	$list = ellada_customs_for_theme( $theme );
	if ( ! $list ) {
		return array( '', 0 );
	}
	$groups = array();
	foreach ( $list as $c ) {
		$g = $c['feast'] ? $c['feast'] : 'Γιορτές';
		if ( ! isset( $groups[ $g ] ) ) {
			$fe           = function_exists( 'ellada_customs_feast' ) ? ellada_customs_feast( $c ) : array( 50 );
			$groups[ $g ] = array( 'o' => (int) $fe[0] * 100 + mb_strlen( $g ), 'items' => array() );
		}
		$groups[ $g ]['items'][] = $c;
	}
	uasort( $groups, fn( $a, $b ) => $a['o'] <=> $b['o'] );
	$star = function_exists( 'ellada_xmas_svg' ) ? ellada_xmas_svg( 'star' ) : '✦';
	$cols = '';
	foreach ( $groups as $g => $grp ) {
		$when = '';
		if ( false !== mb_strpos( $g, 'Φώτα' ) || false !== mb_strpos( $g, 'Δωδεκ' ) ) {
			$when = 'Δωδεκαήμερο';
		} elseif ( 'Χριστούγεννα' === $g ) {
			$when = '24–25 Δεκ.';
		} elseif ( 'Πρωτοχρονιά' === $g ) {
			$when = '31 Δεκ. – 1 Ιαν.';
		}
		$cards = '';
		foreach ( $grp['items'] as $c ) {
			$teaser = function_exists( 'ellada_customs_teaser' ) ? ellada_customs_teaser( $c, 22 ) : wp_trim_words( $c['paras'][0], 22, '…' );
			$url    = function_exists( 'ellada_customs_url' ) ? ellada_customs_url( $c ) : get_permalink( $c['loc'] ) . '#ethima';
			$cards .= '<li class="cv2-cu"><a href="' . esc_url( $url ) . '"><span class="cv2-cu__feast">' . esc_html( $g ) . '</span><span class="cv2-cu__place"><span aria-hidden="true">📍</span> ' . esc_html( $c['place'] ) . '</span>'
				. '<strong class="cv2-cu__h">' . esc_html( $c['title'] ) . '</strong><span class="cv2-cu__t">' . esc_html( $teaser ) . '</span><em class="cv2-cu__more">Διαβάστε το έθιμο <span aria-hidden="true">→</span></em></a></li>';
		}
		$cols .= '<div class="cv2-cug' . ( count( $grp['items'] ) > 2 ? ' is-many' : '' ) . '"><p class="cv2-cug__h">' . $star . '<strong>' . esc_html( $g ) . '</strong>' . ( $when ? '<span>' . esc_html( $when ) . '</span>' : '' ) . '</p><ul class="cv2-cug__list">' . $cards . '</ul></div>';
	}
	$all = function_exists( 'ellada_customs_v2' ) && ellada_customs_v2() && function_exists( 'ellada_customs_page_url' ) ? ellada_customs_page_url() : '';
	$html = '<section class="cv2-cus" id="ethima-giorton" aria-labelledby="cv2-cus-h"><div class="cv2-wrap"><div class="cv2-cus__head"><div><p class="cv2-eyebrow-s is-gold">Παράδοση</p>'
		. '<h2 class="cv2-h2 is-light is-upper" id="cv2-cus-h">Έθιμα <span>των γιορτών</span></h2><p class="cv2-sub is-light">Πέρα από το τραπέζι: πώς υποδέχονται τις γιορτές σε κάθε γωνιά της Ελλάδας, με τη σειρά του ημερολογίου.</p></div>'
		. ( $all ? '<a class="cv2-cus__all" href="' . esc_url( $all ) . '">Όλα τα ήθη &amp; έθιμα →</a>' : '' ) . '</div><div class="cv2-cus__cols">' . $cols . '</div>'
		. '<p class="cv2-cus__swipe" aria-hidden="true">← σύρετε · ' . count( $list ) . ' έθιμα</p></div></section>';
	return array( $html, count( $list ) );
}

function ellada_cv2_html( $cid ) {
	$ids = ellada_cv2_ids( $cid );
	if ( ! $ids ) {
		return '';
	}
	$theme = ellada_cv2_theme( $cid );
	$xmas  = 'christmas' === $theme;
	$rs    = array_map( 'ellada_cv2_data', $ids );
	$by    = array( 'arxi' => array(), 'kyrio' => array(), 'glyko' => array() );
	$slug  = array();
	$cnt   = array();
	foreach ( $rs as $r ) {
		$by[ $r['course'] ][]                  = $r;
		$slug[ get_post_field( 'post_name', $r['id'] ) ] = $r;
		if ( $r['region'] ) {
			$cnt[ $r['region'] ] = ( $cnt[ $r['region'] ] ?? 0 ) + 1;
		}
	}
	// Το «πιάτο της γιορτής»: το κυρίως με φωτογραφία και τον περισσότερο χρόνο (αν υπάρχουν ≥ 4 κυρίως).
	$feat = null;
	if ( count( $by['kyrio'] ) >= 4 ) {
		$cand = array_filter( $by['kyrio'], fn( $r ) => $r['thumb'] );
		usort( $cand, fn( $a, $b ) => $b['total'] <=> $a['total'] );
		$feat = $cand[0] ?? null;
	}
	list( $cus_html, $cus_n ) = ellada_cv2_customs_html( $theme );
	$easy  = count( array_filter( $rs, fn( $r ) => 1 === $r['diff'] ) );
	$star  = function_exists( 'ellada_xmas_svg' ) ? ellada_xmas_svg( 'star' ) : '✦';

	/* ── Hero ── */
	$title = get_the_title( $cid );
	$words = explode( ' ', $title );
	$last  = count( $words ) > 1 ? array_pop( $words ) : '';
	$h1    = esc_html( implode( ' ', $words ) ) . ( $last ? ' <span>' . esc_html( $last ) . '</span>' : '' );
	$lead  = '';
	if ( preg_match( '/<p[^>]*>(.*?)<\/p>/su', (string) get_post_field( 'post_content', $cid ), $m ) ) {
		$lead = trim( wp_strip_all_tags( $m[1] ) );
	}
	if ( '' === $lead ) {
		$lead = trim( (string) get_post_meta( $cid, 'short_description', true ) );
	}
	$lead .= ( $lead ? ' ' : '' ) . 'Μαζέψαμε τις συνταγές σε ένα μενού, από τον μεζέ ως το γλυκό.';
	$pics  = array();
	foreach ( array_merge( $feat ? array( $feat ) : array(), $by['glyko'], $by['arxi'], $by['kyrio'] ) as $r ) {
		if ( $r['thumb'] && ! isset( $pics[ $r['id'] ] ) ) {
			$pics[ $r['id'] ] = $r;
		}
	}
	$pics    = array_slice( array_values( $pics ), 0, 4 );
	$collage = '';
	foreach ( $pics as $i => $r ) {
		$collage .= '<a class="cv2-col cv2-col--' . ( $i + 1 ) . '" href="' . esc_url( $r['url'] ) . '" tabindex="-1" aria-hidden="true">' . ellada_cv2_img( $r, 'medium_large', '(max-width: 767px) 170px, 340px', 0 === $i ) . '</a>';
	}
	$stats = '<li><b>' . count( $rs ) . '</b> συνταγές</li>' . ( count( $cnt ) > 1 ? '<li><b>' . count( $cnt ) . '</b> περιφέρειες</li>' : '' )
		. ( $cus_n ? '<li><b>' . $cus_n . '</b> έθιμα</li>' : '' ) . ( $easy ? '<li><b>' . $easy . '</b> ' . ( 1 === $easy ? 'εύκολη' : 'εύκολες' ) . '</li>' : '' );
	$arch  = get_post_type_archive_link( 'ellada_recipe' );
	$carch = get_post_type_archive_link( 'ellada_collection' );
	$stars = '';
	if ( $xmas ) {
		foreach ( array( array( 4, 12, 12, .8 ), array( 31, 8, 9, .6 ), array( 46, 20, 14, .9 ), array( 38, 80, 10, .6 ), array( 8, 88, 8, .5 ), array( 54, 62, 9, .5 ), array( 24, 42, 7, .4 ) ) as $s ) {
			$stars .= sprintf( '<span style="left:%d%%;top:%d%%;width:%dpx;height:%dpx;opacity:%s">%s</span>', $s[0], $s[1], $s[2], $s[2], $s[3], $star );
		}
	}
	$o  = '<div class="cv2" data-cv2>';
	$o .= '<section class="cv2-hero"><div class="cv2-hero__stars" aria-hidden="true">' . $stars . '</div><div class="cv2-wrap cv2-hero__in"><div class="cv2-hero__text">'
		. '<nav class="cv2-crumbs" aria-label="Διαδρομή"><a href="' . esc_url( $arch ) . '">Συνταγές</a> <span aria-hidden="true">›</span> ' . ( $carch ? '<a href="' . esc_url( $carch ) . '">Συλλογές</a>' : 'Συλλογές' ) . '</nav>'
		. '<p class="cv2-eyebrow-s is-gold">' . $star . ( $xmas ? 'Αφιέρωμα · Χριστούγεννα &amp; Πρωτοχρονιά' : 'Συλλογή' ) . '</p>'
		. '<h1 class="cv2-h1">' . $h1 . '</h1><p class="cv2-lead">' . esc_html( $lead ) . '</p><ul class="cv2-stats">' . $stats
		. ( $xmas ? '<li class="is-count" data-cv2-count hidden></li>' : '' ) . '</ul>'
		. '<p class="cv2-hero__btns"><a class="cv2-btn is-gold" href="#cv2-menu">Στρώστε το τραπέζι <span aria-hidden="true">↓</span></a>'
		. ( $cus_html ? '<a class="cv2-btn is-ghost" href="#ethima-giorton">Τα έθιμα των γιορτών</a>' : '' ) . '</p></div>'
		. '<div class="cv2-hero__pics" aria-hidden="true">' . $collage . ( count( $cnt ) > 2 ? '<span class="cv2-hero__badge">' . $star . 'από όλη την Ελλάδα</span>' : '' ) . '</div></div></section>';

	/* ── Χάρτης ── */
	if ( count( $cnt ) > 1 ) {
		arsort( $cnt );
		$rows = '';
		foreach ( $cnt as $reg => $n ) {
			$dishes = array_map( fn( $r ) => ellada_cv2_dish( $r['title'] ), array_filter( $rs, fn( $r ) => $r['region'] === $reg ) );
			$rows  .= '<li><button type="button" class="cv2-reg" data-cv2-reg="' . esc_attr( $reg ) . '" aria-pressed="false"><span class="cv2-reg__n">' . (int) $n . '</span><strong>' . esc_html( ellada_cv2_short_region( $reg ) ) . '</strong><span class="cv2-reg__d">' . esc_html( implode( ' · ', $dishes ) ) . '</span></button></li>';
		}
		$o .= '<section class="cv2-wrap cv2-sec cv2-mapsec" aria-labelledby="cv2-map-h"><div class="cv2-map">' . ellada_cv2_map( $cnt ) . '</div><div class="cv2-mapsec__text"><p class="cv2-eyebrow-s">Από πού έρχονται</p>'
			. '<h2 class="cv2-h2" id="cv2-map-h">Ένα τραπέζι, όλη η Ελλάδα</h2><p class="cv2-sub">Οι αριθμοί στον χάρτη δείχνουν πόσες συνταγές έχει κάθε περιφέρεια. Πατήστε μια περιφέρεια για να δείτε μόνο τις δικές της.</p><ul class="cv2-regs">' . $rows . '</ul></div></section>';
	}

	/* ── Φίλτρα ── */
	$names = array( 'arxi' => 'Για αρχή', 'kyrio' => 'Το κυρίως', 'glyko' => 'Τα γλυκά' );
	$tabs  = '<button type="button" class="cv2-tab is-on" data-cv2-tab="" aria-pressed="true">Όλο το τραπέζι <span>' . count( $rs ) . '</span></button>';
	foreach ( $names as $k => $n ) {
		if ( $by[ $k ] ) {
			$tabs .= '<button type="button" class="cv2-tab" data-cv2-tab="' . $k . '" aria-pressed="false">' . esc_html( $n ) . ' <span>' . count( $by[ $k ] ) . '</span></button>';
		}
	}
	$chips = '';
	foreach ( array( 'easy' => array( 'Εύκολες', $easy ), 'quick' => array( 'Έως 2 ώρες', count( array_filter( $rs, fn( $r ) => $r['total'] <= 120 ) ) ), 'ahead' => array( 'Θέλουν αναμονή', count( array_filter( $rs, fn( $r ) => $r['rest'] > 0 ) ) ) ) as $k => $c ) {
		if ( $c[1] ) {
			$chips .= '<button type="button" class="cv2-chip" data-cv2-chip="' . $k . '" aria-pressed="false">' . esc_html( $c[0] ) . '</button>';
		}
	}
	$o .= '<div class="cv2-wrap"><div class="cv2-bar" id="cv2-menu"><div class="cv2-tabs" role="group" aria-label="Μέρος του τραπεζιού">' . $tabs . '</div><div class="cv2-chips" role="group" aria-label="Φίλτρα">' . $chips
		. '<button type="button" class="cv2-chip is-reg" data-cv2-regclear hidden></button></div></div><p class="cv2-status" aria-live="polite" data-cv2-status></p></div>';

	/* ── Μενού 01–03 ── */
	$subs = array(
		'arxi'  => $xmas ? 'Μεζέδες και πίτες που μπαίνουν πρώτοι στο τραπέζι.' : 'Μεζέδες, σαλάτες και πίτες.',
		'kyrio' => $xmas ? 'Τα φαγητά που σιγοψήνονται από το πρωί: χοιρινό, λάχανο, γάστρα.' : 'Τα κυρίως πιάτα της συλλογής.',
		'glyko' => $xmas ? 'Σιρόπι, καρύδι, μέλι και η κουλούρα της γιορτής.' : 'Γλυκά και κεράσματα.',
	);
	$num = 0;
	foreach ( $names as $k => $n ) {
		if ( ! $by[ $k ] ) {
			continue;
		}
		++$num;
		$cards = '';
		foreach ( $by[ $k ] as $r ) {
			if ( $feat && $feat['id'] === $r['id'] ) {
				continue;
			}
			$cards .= ellada_cv2_card( $r, $xmas, 'arxi' === $k );
		}
		$o .= '<section class="cv2-course is-' . $k . '" data-cv2-course="' . $k . '" aria-labelledby="cv2-c-' . $k . '"><div class="cv2-wrap"><div class="cv2-course__head"><span class="cv2-course__num" aria-hidden="true">' . sprintf( '%02d', $num ) . '</span>'
			. '<div><h2 class="cv2-h2" id="cv2-c-' . $k . '">' . esc_html( $n ) . '</h2><p class="cv2-sub">' . esc_html( $subs[ $k ] ) . '</p></div><span class="cv2-course__n">' . count( $by[ $k ] ) . ' ' . ( 1 === count( $by[ $k ] ) ? 'συνταγή' : 'συνταγές' ) . '</span></div>'
			. ( 'kyrio' === $k && $feat ? ellada_cv2_big( $feat, $xmas ) : '' ) . '<div class="cv2-grid is-' . $k . '">' . $cards . '</div></div></section>';
	}
	$o .= '<div class="cv2-wrap"><p class="cv2-empty" data-cv2-empty hidden>Καμία συνταγή με αυτά τα φίλτρα. <button type="button" data-cv2-reset>Δείτε όλο το τραπέζι</button></p></div>';

	/* ── Πλάνο, έθιμα ── */
	if ( $xmas ) {
		$o .= ellada_cv2_plan_html( $slug );
	}
	$o .= $cus_html;

	/* ── Έρχονται + CTA ── */
	$occ   = function_exists( 'ellada_collection_theme_occasions' ) ? ( ellada_collection_theme_occasions()[ $theme ] ?? array() ) : array();
	$soon  = $occ ? get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'draft',
			'posts_per_page' => 8,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => 'recipe_occasion', 'field' => 'slug', 'terms' => $occ ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	) : array();
	$contact = get_page_by_path( 'epikoinonia' );
	$curl    = $contact ? add_query_arg( 'thema', 'syntagi', get_permalink( $contact ) ) : '';
	$o      .= '<section class="cv2-wrap cv2-sec cv2-end">';
	if ( $soon ) {
		$li = '';
		foreach ( $soon as $sid ) {
			$li .= '<li>' . esc_html( get_the_title( $sid ) ) . '</li>';
		}
		$o .= '<div class="cv2-soon"><p class="cv2-eyebrow-s">' . $star . ( $xmas ? 'Έρχονται για την Πρωτοχρονιά' : 'Έρχονται σύντομα' ) . '</p><p class="cv2-soon__h">Ακόμα ' . count( $soon ) . ( 1 === count( $soon ) ? ' συνταγή' : ' συνταγές' ) . ' στον φούρνο</p><ul class="cv2-soon__list">' . $li . '</ul></div>';
	}
	$o .= '<div class="cv2-cta"><p class="cv2-cta__h">' . ( $xmas ? 'Η γιαγιά σας έφτιαχνε κάτι άλλο;' : 'Έχετε μια συνταγή για εδώ;' ) . '</p><p>Στείλτε μας τη γιορτινή συνταγή του τόπου σας και θα τη βάλουμε στο τραπέζι.</p><p class="cv2-cta__btns">'
		. ( $curl ? '<a class="cv2-btn is-dark" href="' . esc_url( $curl ) . '">Στείλτε τη συνταγή →</a>' : '' )
		. '<button type="button" class="cv2-btn is-line" data-cv2-share data-title="' . esc_attr( $title ) . '">Μοιραστείτε τη συλλογή</button></p></div></section>';
	$o .= '</div>';
	return $o;
}

/* Η σελίδα τυπώνεται στη θέση του [ellada_cards source=collection] (μετά τα φίλτρα 20/30 των εθίμων/schema). */
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		static $done = false;
		if ( $done || 'ellada_cards' !== $tag || 'collection' !== ( $attr['source'] ?? '' ) || ! ellada_cv2_on() ) {
			return $out;
		}
		$html = ellada_cv2_html( get_queried_object_id() );
		if ( '' === $html ) {
			return $out;
		}
		$done = true;
		return $html;
	},
	40,
	3
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( ellada_cv2_on() ) {
			$classes[] = 'ellada-cv2';
		}
		return $classes;
	}
);

/* Ένα H1: ο κρυφός τίτλος του template γίνεται <p hidden>. */
add_filter(
	'elementor/frontend/the_content',
	function ( $html ) {
		if ( ! ellada_cv2_on() || false === strpos( $html, 's-col-title' ) ) {
			return $html;
		}
		return preg_replace( '#<h1([^>]*\bs-col-title\b[^>]*)>(.*?)</h1>#s', '<p$1 hidden>$2</p>', $html, 1 );
	}
);

/* Προφόρτωση της πρώτης φωτογραφίας του κολάζ (LCP). */
add_action(
	'wp_head',
	function () {
		if ( ! ellada_cv2_on() ) {
			return;
		}
		$ids = ellada_cv2_ids( get_queried_object_id() );
		$rs  = array_filter( array_map( 'ellada_cv2_data', $ids ), fn( $r ) => 'kyrio' === $r['course'] && $r['thumb'] );
		usort( $rs, fn( $a, $b ) => $b['total'] <=> $a['total'] );
		$r = reset( $rs );
		if ( $r && count( $rs ) >= 4 ) {
			$src = wp_get_attachment_image_src( $r['thumb'], 'medium_large' );
			if ( $src ) {
				echo '<link rel="preload" as="image" href="' . esc_url( $src[0] ) . '" fetchpriority="high">' . "\n";
			}
		}
	},
	2
);

add_action(
	'wp_footer',
	function () {
		if ( ! ellada_cv2_on() ) {
			return;
		}
		?>
		<script>
		(function () {
			var root = document.querySelector('[data-cv2]');
			if (!root) return;
			var st = { tab: '', chips: {}, reg: '' };
			var items = [].slice.call(root.querySelectorAll('.cv2-card,.cv2-big'));
			var status = root.querySelector('[data-cv2-status]'), empty = root.querySelector('[data-cv2-empty]');
			var regClear = root.querySelector('[data-cv2-regclear]');
			function short(r) { var b = root.querySelector('[data-cv2-reg="' + r.replace(/"/g, '') + '"] strong'); return b ? b.textContent : r; }
			function apply() {
				var n = 0;
				items.forEach(function (el) {
					var ok = (!st.tab || el.dataset.c === st.tab) && (!st.chips.easy || el.dataset.d === '1') && (!st.chips.quick || +el.dataset.t <= 120) && (!st.chips.ahead || el.dataset.a === '1') && (!st.reg || el.dataset.r === st.reg);
					el.hidden = !ok; if (ok) n++;
				});
				root.querySelectorAll('[data-cv2-course]').forEach(function (s) { s.hidden = !s.querySelector('.cv2-card:not([hidden]),.cv2-big:not([hidden])'); });
				var any = st.tab || st.reg || Object.keys(st.chips).some(function (k) { return st.chips[k]; });
				empty.hidden = n > 0;
				status.textContent = any ? (n === 1 ? '1 συνταγή' : n + ' συνταγές') : '';
				regClear.hidden = !st.reg; regClear.textContent = st.reg ? short(st.reg) + ' ×' : '';
				root.querySelectorAll('[data-cv2-reg]').forEach(function (b) { var on = b.dataset.cv2Reg === st.reg; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
			}
			root.querySelectorAll('[data-cv2-tab]').forEach(function (b) {
				b.addEventListener('click', function () {
					st.tab = b.dataset.cv2Tab;
					root.querySelectorAll('[data-cv2-tab]').forEach(function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
					apply();
				});
			});
			root.querySelectorAll('[data-cv2-chip]').forEach(function (b) {
				b.addEventListener('click', function () { var k = b.dataset.cv2Chip; st.chips[k] = !st.chips[k]; b.classList.toggle('is-on', st.chips[k]); b.setAttribute('aria-pressed', st.chips[k] ? 'true' : 'false'); apply(); });
			});
			root.querySelectorAll('[data-cv2-reg]').forEach(function (b) {
				b.addEventListener('click', function () {
					st.reg = st.reg === b.dataset.cv2Reg ? '' : b.dataset.cv2Reg; apply();
					if (st.reg) { var m = document.getElementById('cv2-menu'); if (m) m.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); }
				});
			});
			regClear.addEventListener('click', function () { st.reg = ''; apply(); });
			var reset = root.querySelector('[data-cv2-reset]');
			if (reset) reset.addEventListener('click', function () { st = { tab: '', chips: {}, reg: '' }; root.querySelectorAll('[data-cv2-chip]').forEach(function (b) { b.classList.remove('is-on'); b.setAttribute('aria-pressed', 'false'); }); var t = root.querySelector('[data-cv2-tab=""]'); if (t) t.click(); else apply(); });
			// Ολόκληρη η κάρτα ανοίγει τη συνταγή (ο σύνδεσμος είναι στον τίτλο).
			items.forEach(function (el) {
				el.addEventListener('click', function (e) { if (e.target.closest('a,button')) return; var a = el.querySelector('h3 a'); if (a) a.click(); });
			});
			// ♡ αποθήκευση (ίδιο localStorage με τις υπόλοιπες σελίδες).
			function favs() { try { var f = JSON.parse(localStorage.getItem('ellada-favs') || 'null'); return Array.isArray(f) ? f : []; } catch (e) { return []; } }
			root.querySelectorAll('[data-cv2-fav]').forEach(function (b) {
				var id = parseInt(b.dataset.cv2Fav, 10);
				function paint() { var on = favs().indexOf(id) !== -1; b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.firstChild.textContent = on ? '♥' : '♡'; b.classList.toggle('is-on', on); }
				paint();
				b.addEventListener('click', function (e) { e.preventDefault(); var f = favs(), i = f.indexOf(id); if (i === -1) f.unshift(id); else f.splice(i, 1); try { localStorage.setItem('ellada-favs', JSON.stringify(f.slice(0, 60))); } catch (er) {} paint(); });
			});
			// Αντίστροφη μέτρηση με την ημερομηνία του επισκέπτη.
			var c = root.querySelector('[data-cv2-count]');
			if (c) {
				var now = new Date(), y = now.getFullYear(), t0 = new Date(y, now.getMonth(), now.getDate());
				var xm = new Date(y, 11, 25), ny = new Date(now.getMonth() === 11 ? y + 1 : y, 0, 1), d, txt = '';
				d = Math.round((xm - t0) / 864e5);
				if (d > 0 && d < 45) txt = d + (d === 1 ? ' μέρα' : ' μέρες') + ' ως τα Χριστούγεννα';
				else { d = Math.round((ny - t0) / 864e5); if (d > 0 && d < 8) txt = d + (d === 1 ? ' μέρα' : ' μέρες') + ' ως την Πρωτοχρονιά'; }
				if (txt) { c.textContent = txt; c.hidden = false; }
			}
			// Εκτύπωση μόνο του πλάνου.
			var pr = root.querySelector('[data-cv2-print]');
			if (pr) pr.addEventListener('click', function () {
				document.documentElement.classList.add('cv2-printplan');
				var off = function () { document.documentElement.classList.remove('cv2-printplan'); window.removeEventListener('afterprint', off); };
				window.addEventListener('afterprint', off); window.print(); setTimeout(off, 1500);
			});
			// Κοινοποίηση της συλλογής.
			var sh = root.querySelector('[data-cv2-share]');
			if (sh) sh.addEventListener('click', function () {
				var url = location.href.split('#')[0].replace(/[?&]ellada_demo=coll2/, '');
				if (navigator.share) { navigator.share({ title: sh.dataset.title, url: url }).catch(function () {}); return; }
				var done = function () { var t = sh.textContent; sh.textContent = '✓ Ο σύνδεσμος αντιγράφηκε'; setTimeout(function () { sh.textContent = t; }, 2200); };
				if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, function () {}); else { window.prompt('Αντιγράψτε τον σύνδεσμο:', url); }
			});
			// Στην προβολή οι σύνδεσμοι προς άλλες συλλογές δεν κρατούν το demo — αρκεί.
		})();
		</script>
		<?php
	},
	40
);
