<?php
/**
 * 1.65.0 — Σελίδα «Συνταγές» v5 (flag `recipes_v5`, προβολή ?ellada_demo=recipes5).
 * Σχέδιο: καμβάς WzZJPH8cCrAbZuDWtdzxdu, πίνακες «Σελίδα «Συνταγές» · υπολογιστής/κινητό» + «Φίλτρα · κινητό».
 *
 * Μόνο στο /syntages/ (αρχείο συνταγών)· οι σελίδες κατηγοριών/διατροφής μένουν στη v4.
 * Το template 122 δεν αλλάζει: το `[ellada_cards source=archive]` τυπώνει όλη τη σελίδα, το `body.ellada-rv5`
 * κρύβει το παλιό hero και το «discover», και το H1 του template γίνεται <p hidden>.
 * Ενότητες: κρεμ hero με αναζήτηση + χάρτη-φίλτρο · «Τώρα στην κουζίνα» (συλλογή · γιορτή/νηστεία · στον πάγκο)
 * · κολλητή μπάρα (κατηγορίες + Περιφέρεια/Διατροφή/Χρόνος/Ταξινόμηση) · όλες οι συνταγές σε μία σελίδα
 * (φίλτρα στον browser, η διεύθυνση κρατά ?perioxi= &diatrofi= &xronos= &kat=) · «Ψάχνετε κάτι γρήγορο;» · CTA.
 * Κινητό: γραμμές με φωτογραφία αριστερά, «Φίλτρα» σε φύλλο από κάτω.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

function ellada_rv5_demo() {
	return ! is_admin() && isset( $_GET['ellada_demo'] ) && 'recipes5' === $_GET['ellada_demo']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function ellada_rv5_on() {
	if ( is_admin() || ! is_post_type_archive( 'ellada_recipe' ) || is_paged() ) {
		return false;
	}
	return ellada_rv5_demo() || ( function_exists( 'ellada_feature' ) && ellada_feature( 'recipes_v5' ) );
}

/** Όλες οι δημοσιευμένες συνταγές (νεότερες πρώτα). */
function ellada_rv5_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'ellada_recipe',
					'post_status'    => 'publish',
					'posts_per_page' => 120,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			)
		);
	}
	return $ids;
}

/** Στοιχεία συνταγής: όσα της συλλογής v2 + κατηγορία, διατροφές, υλικά εποχής. */
function ellada_rv5_data( $id, $month ) {
	$r          = ellada_cv2_data( $id );
	$cats       = get_the_terms( $id, 'recipe_category' ) ?: array();
	$diets      = get_the_terms( $id, 'recipe_diet' ) ?: array();
	$r['cat']   = $cats ? $cats[0]->slug : '';
	$r['catn']  = $cats ? $cats[0]->name : '';
	$r['diets'] = wp_list_pluck( $diets, 'slug' );
	$r['dietn'] = $diets ? $diets[0]->name : '';
	$r['prod']  = function_exists( 'ellada_h3b_matches' ) ? ellada_h3b_matches( $id, $month ) : array();
	$r['date']  = (int) get_post_time( 'U', true, $id );
	return $r;
}

/** Κάρτα: όπως της συλλογής, με διατροφή πάνω αριστερά και χάρτη περιφέρειας όταν λείπει η φωτογραφία. */
function ellada_rv5_card( $r, $i ) {
	$media = $r['thumb']
		? ellada_cv2_img( $r, 'medium_large', '(max-width: 767px) 112px, (max-width: 1100px) 45vw, 380px', $i < 3 )
		: '<span class="rv5-ph" aria-hidden="true">' . ( function_exists( 'ellada_mini_map_svg' ) ? ellada_mini_map_svg( $r['region'], 'rv5-ph__map' ) : '' ) . '<span class="rv5-ph__t">Φωτογραφία σύντομα</span></span>';
	$diet  = $r['dietn'] ? '<span class="rv5-diet">' . esc_html( $r['dietn'] ) . '</span>' : '';
	$attrs = sprintf(
		' data-cat="%s" data-diet="%s" data-t="%d" data-d="%d" data-r="%s" data-p="%s" data-date="%d" data-ttl="%s" data-i="%d"',
		esc_attr( $r['cat'] ),
		esc_attr( implode( ' ', $r['diets'] ) ),
		$r['total'],
		$r['diff'],
		esc_attr( $r['region'] ),
		esc_attr( implode( '|', $r['prod'] ) ),
		$r['date'],
		esc_attr( $r['title'] ),
		$i
	);
	$place = $r['region'] ? ellada_cv2_short_region( $r['region'] ) : $r['place'];
	return '<article class="cv2-card rv5-card"' . $attrs . '>'
		. '<div class="cv2-media">' . $media . $diet . ( $place ? '<span class="cv2-place">' . esc_html( $place ) . '</span>' : '' ) . '</div>'
		. '<div class="cv2-body"><span class="rv5-eyebrow">' . esc_html( $r['catn'] ) . ( $place ? '<span class="rv5-eyebrow__pl"> · ' . esc_html( $place ) . '</span>' : '' ) . '</span>'
		. '<h3 class="cv2-title"><a href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['title'] ) . '</a></h3>'
		. '<p class="cv2-meta">' . ellada_cv2_meta( $r ) . '</p></div>' . ellada_cv2_fav( $r ) . '</article>';
}

/** Χάρτης-φίλτρο: περιφέρειες με συνταγές πατιούνται. */
function ellada_rv5_map( $counts ) {
	$mini = function_exists( 'ellada_regions_mini' ) ? ellada_regions_mini() : array();
	if ( empty( $mini['regions'] ) ) {
		return '';
	}
	$paths = '';
	$marks = '';
	$nudge = array( 'Ανατολική Μακεδονία και Θράκη' => array( 4, 2 ), 'Κεντρική Μακεδονία' => array( -6, 4 ), 'Ιόνια Νησιά' => array( -6, 10 ), 'Βόρειο Αιγαίο' => array( 4, 10 ), 'Πελοπόννησος' => array( 0, 6 ) );
	foreach ( $mini['regions'] as $name => $d ) {
		$on = isset( $counts[ $name ] );
		if ( ! $on ) {
			$paths .= '<path d="' . esc_attr( $d ) . '"/>';
			continue;
		}
		$n      = (int) $counts[ $name ];
		$label  = $name . ': ' . $n . ( 1 === $n ? ' συνταγή' : ' συνταγές' );
		$paths .= '<path class="is-on" d="' . esc_attr( $d ) . '" data-rv5-reg="' . esc_attr( $name ) . '" role="button" tabindex="0" aria-pressed="false" aria-label="' . esc_attr( $label ) . '"><title>' . esc_html( $label ) . '</title></path>';
		preg_match_all( '/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $d, $m );
		$xs = array_map( 'floatval', $m[1] );
		$ys = array_map( 'floatval', $m[2] );
		if ( $xs ) {
			$x      = ( min( $xs ) + max( $xs ) ) / 2 + ( $nudge[ $name ][0] ?? 0 );
			$y      = ( min( $ys ) + max( $ys ) ) / 2 + ( $nudge[ $name ][1] ?? 0 );
			$marks .= sprintf( '<g class="cv2-mapn" aria-hidden="true"><circle cx="%.1f" cy="%.1f" r="8"/><text x="%.1f" y="%.1f" text-anchor="middle">%d</text></g>', $x, $y, $x, $y + 3.6, $n );
		}
	}
	return '<svg class="rv5-map__svg" viewBox="' . esc_attr( $mini['viewBox'] ?? '0 0 300 260' ) . '" role="group" aria-label="Χάρτης: πατήστε μια περιφέρεια για να δείτε τις συνταγές της">' . $paths . $marks . '</svg>';
}

function ellada_rv5_select( $name, $label, $all, $opts, $cur ) {
	$o = '<label class="rv5-sel"><span class="rv5-sel__l">' . esc_html( $label ) . '</span><select data-rv5-f="' . esc_attr( $name ) . '"><option value="">' . esc_html( $all ) . '</option>';
	foreach ( $opts as $v => $t ) {
		$o .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( (string) $cur, (string) $v, false ), esc_html( $t ) );
	}
	return $o . '</select></label>';
}

function ellada_rv5_html() {
	$ids = ellada_rv5_ids();
	if ( ! $ids ) {
		return '';
	}
	$now   = current_datetime();
	$month = (int) $now->format( 'n' );
	$rs    = array();
	foreach ( $ids as $id ) {
		$rs[] = ellada_rv5_data( $id, $month );
	}
	$n     = count( $rs );
	$cnt   = array();
	$cats  = array();
	$diets = array();
	foreach ( $rs as $r ) {
		if ( $r['region'] ) {
			$cnt[ $r['region'] ] = ( $cnt[ $r['region'] ] ?? 0 ) + 1;
		}
		if ( $r['cat'] ) {
			$cats[ $r['cat'] ] = array( $r['catn'], ( $cats[ $r['cat'] ][1] ?? 0 ) + 1 );
		}
		foreach ( $r['diets'] as $d ) {
			$diets[ $d ] = ( $diets[ $d ] ?? 0 ) + 1;
		}
	}
	uasort( $cats, fn( $a, $b ) => $b[1] <=> $a[1] );
	$f     = function_exists( 'ellada_recipe_filter_values' ) ? ellada_recipe_filter_values() : array( 'perioxi' => '', 'diatrofi' => '', 'xronos' => 0 );
	$kat   = isset( $_GET['kat'] ) ? sanitize_title( wp_unslash( $_GET['kat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$kat   = isset( $cats[ $kat ] ) ? $kat : '';
	$arch  = get_post_type_archive_link( 'ellada_recipe' );

	/* ── Hero ── */
	$o  = '<div class="cv2 rv5" data-rv5>';
	$o .= '<section class="rv5-hero"><div class="cv2-wrap rv5-hero__in"><div class="rv5-hero__text">'
		. '<p class="cv2-eyebrow-s">Από κάθε γωνιά της Ελλάδας</p><h1 class="rv5-h1">Συνταγές</h1>'
		. '<p class="rv5-lead">' . esc_html( function_exists( 'ellada_recipes_intro_text' ) ? ellada_recipes_intro_text() : '' ) . '</p>'
		. '<form class="rv5-search" role="search" action="' . esc_url( home_url( '/' ) ) . '" method="get"><label class="ellada-sr" for="rv5-q">Αναζήτηση συνταγής</label>'
		. '<span class="rv5-search__i" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>'
		. '<input id="rv5-q" type="search" name="s" placeholder="Συνταγή, υλικό ή τόπος — π.χ. «λάχανο», «Ήπειρος»" autocomplete="off"><button type="submit">Αναζήτηση</button></form>'
		. '<p class="rv5-totals"><b>' . $n . '</b> ' . ( 1 === $n ? 'συνταγή' : 'συνταγές' ) . ( count( $cnt ) > 1 ? ' από <b>' . count( $cnt ) . '</b> περιφέρειες' : '' ) . ' · νέες κάθε εβδομάδα</p></div>'
		. ( count( $cnt ) > 1 ? '<div class="rv5-map">' . ellada_rv5_map( $cnt ) . '<p class="rv5-map__cap">Πατήστε μια περιφέρεια για να δείτε μόνο τις συνταγές της.</p></div>' : '' )
		. '</div></section>';

	/* ── Τώρα στην κουζίνα ── */
	$occ  = function_exists( 'ellada_season_occasion' ) ? ellada_season_occasion( $now ) : null;
	$sea  = function_exists( 'ellada_season_of_month' ) ? ellada_season_of_month( $month ) : 'winter';
	$col  = function_exists( 'ellada_collection_by_theme' ) ? ellada_collection_by_theme( $occ ? $occ[2] : array( $sea ) ) : 0;
	$now3 = '';
	if ( $col && function_exists( 'ellada_cv2_ids' ) ) {
		$cids = ellada_cv2_ids( $col );
		$pics = '';
		$cr   = array();
		$k    = 0;
		foreach ( $cids as $cid ) {
			$reg = function_exists( 'ellada_recipe_region' ) ? (string) ellada_recipe_region( $cid ) : '';
			if ( $reg ) {
				$cr[ $reg ] = 1;
			}
			$th = (int) get_post_thumbnail_id( $cid );
			if ( $th && $k < 4 ) {
				$pics .= wp_get_attachment_image( $th, 'medium', false, array( 'class' => 'rv5-col__img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 767px) 50vw, 200px' ) );
				++$k;
			}
		}
		$theme = function_exists( 'ellada_cv2_theme' ) ? ellada_cv2_theme( $col ) : '';
		$cus   = 'christmas' === $theme || 'easter' === $theme ? ( function_exists( 'ellada_customs_for_theme' ) ? count( ellada_customs_for_theme( $theme ) ) : 0 ) : 0;
		$bits  = array( count( $cids ) . ' συνταγές' );
		if ( count( $cr ) > 1 ) {
			$bits[] = count( $cr ) . ' περιφέρειες';
		}
		if ( $cus ) {
			$bits[] = $cus . ' έθιμα';
		}
		$now3 .= '<a class="rv5-now rv5-col" href="' . esc_url( get_permalink( $col ) ) . '"><span class="rv5-col__pics' . ( $k < 4 ? ' is-few' : '' ) . '" aria-hidden="true">' . $pics . '</span><span class="rv5-col__shade" aria-hidden="true"></span>'
			. '<span class="rv5-col__body"><span class="rv5-tag">Συλλογή</span><strong class="rv5-col__h">' . esc_html( get_the_title( $col ) ) . '</strong><span class="rv5-col__m">' . esc_html( implode( ' · ', $bits ) ) . ' <span aria-hidden="true">→</span></span></span></a>';
	}
	if ( $occ ) {
		$cd   = function_exists( 'ellada_h3b_countdown' ) ? ellada_h3b_countdown( $now, $occ[0] ) : null;
		$fast = in_array( 'fasting', $occ[2], true );
		$nist = $diets['nistisimo'] ?? 0;
		$now3 .= '<div class="rv5-now rv5-occ"><p class="rv5-occ__e">Αυτές τις μέρες</p><h3 class="rv5-occ__h">' . esc_html( $occ[0] ) . '</h3><p class="rv5-occ__t">' . esc_html( $occ[1] ) . '</p>'
			. ( $cd ? '<p class="rv5-occ__cd"><b>' . (int) $cd[0] . '</b> ' . esc_html( $cd[1] ) . '</p>' : '' )
			. ( $fast && $nist ? '<a class="rv5-occ__btn" href="' . esc_url( add_query_arg( 'diatrofi', 'nistisimo', $arch ) ) . '" data-rv5-set="diatrofi:nistisimo">Νηστίσιμες συνταγές · ' . (int) $nist . ' <span aria-hidden="true">→</span></a>' : '' ) . '</div>';
	}
	if ( function_exists( 'ellada_season_calendar' ) ) {
		list( $fruits, $veg ) = ellada_season_calendar()[ $month ];
		$have = array();
		foreach ( $rs as $r ) {
			foreach ( $r['prod'] as $p ) {
				$have[ $p ] = ( $have[ $p ] ?? 0 ) + 1;
			}
		}
		$items = array_merge( $veg, $fruits );
		usort( $items, fn( $a, $b ) => ( $have[ $b ] ?? 0 ) <=> ( $have[ $a ] ?? 0 ) );
		$chips = '';
		foreach ( array_slice( $items, 0, 10 ) as $p ) {
			$chips .= isset( $have[ $p ] )
				? '<li><button type="button" class="is-on" data-rv5-prod="' . esc_attr( $p ) . '" aria-pressed="false">' . esc_html( $p ) . ' <span class="rv5-dot" aria-label="(' . (int) $have[ $p ] . ' με συνταγή)">●</span></button></li>'
				: '<li><span>' . esc_html( $p ) . '</span></li>';
		}
		$months = array( 1 => 'Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο' );
		$short  = array( 1 => 'ΙΑΝ', 'ΦΕΒ', 'ΜΑΡ', 'ΑΠΡ', 'ΜΑΪ', 'ΙΟΥΝ', 'ΙΟΥΛ', 'ΑΥΓ', 'ΣΕΠ', 'ΟΚΤ', 'ΝΟΕ', 'ΔΕΚ' );
		arsort( $have );
		$top = array_slice( array_keys( $have ), 0, 2 );
		$tn  = count( array_filter( $rs, fn( $r ) => array_intersect( $top, $r['prod'] ) ) );
		$now3 .= '<div class="rv5-now rv5-bench"><span class="rv5-bench__wm" aria-hidden="true">' . esc_html( $short[ $month ] ) . '</span><h3 class="rv5-bench__h">Στον πάγκο τον ' . esc_html( $months[ $month ] ) . '</h3>'
			. '<ul class="rv5-bench__chips">' . $chips . '</ul>'
			. ( $top ? '<button type="button" class="rv5-bench__go" data-rv5-prod="' . esc_attr( implode( '|', $top ) ) . '">Με ' . esc_html( mb_strtolower( implode( ' & ', $top ), 'UTF-8' ) ) . ': ' . (int) $tn . ' <span aria-hidden="true">→</span></button>' : '<p class="rv5-bench__note"><span class="rv5-dot" aria-hidden="true">●</span> = υπάρχει συνταγή</p>' )
			. '</div>';
	}
	if ( $now3 ) {
		$o .= '<section class="cv2-wrap rv5-nowsec" aria-labelledby="rv5-now-h"><h2 class="rv5-h2s" id="rv5-now-h">Τώρα στην κουζίνα</h2><div class="rv5-nowrow">' . $now3 . '</div></section>';
	}

	/* ── Μπάρα ── */
	$tabs = '<button type="button" class="cv2-tab' . ( $kat ? '' : ' is-on' ) . '" data-rv5-cat="" aria-pressed="' . ( $kat ? 'false' : 'true' ) . '">Όλες <span>' . $n . '</span></button>';
	foreach ( $cats as $slug => $c ) {
		$tabs .= '<button type="button" class="cv2-tab' . ( $kat === $slug ? ' is-on' : '' ) . '" data-rv5-cat="' . esc_attr( $slug ) . '" aria-pressed="' . ( $kat === $slug ? 'true' : 'false' ) . '">' . esc_html( $c[0] ) . ' <span>' . (int) $c[1] . '</span></button>';
	}
	arsort( $cnt );
	$regs = array();
	foreach ( $cnt as $reg => $c ) {
		$regs[ $reg ] = ellada_cv2_short_region( $reg ) . ' (' . $c . ')';
	}
	$dopts = array();
	foreach ( $diets as $slug => $c ) {
		$t = get_term_by( 'slug', $slug, 'recipe_diet' );
		if ( $t ) {
			$dopts[ $slug ] = $t->name . ' (' . $c . ')';
		}
	}
	$topts = array();
	foreach ( array( 30 => 'Έως 30 λεπτά', 60 => 'Έως 1 ώρα', 120 => 'Έως 2 ώρες' ) as $lim => $lab ) {
		$c = count( array_filter( $rs, fn( $r ) => $r['total'] > 0 && $r['total'] <= $lim ) );
		if ( $c ) {
			$topts[ $lim ] = $lab . ' (' . $c . ')';
		}
	}
	$xr      = isset( $_GET['xronos'] ) ? absint( $_GET['xronos'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$xr      = isset( $topts[ $xr ] ) ? $xr : 0;
	$selects = ellada_rv5_select( 'perioxi', 'Περιφέρεια', 'Όλη η Ελλάδα', $regs, $f['perioxi'] )
		. ( $dopts ? ellada_rv5_select( 'diatrofi', 'Διατροφή', 'Όλες', $dopts, $f['diatrofi'] ) : '' )
		. ( $topts ? ellada_rv5_select( 'xronos', 'Χρόνος', 'Οποιοσδήποτε', $topts, $xr ) : '' );
	$sort    = ellada_rv5_select( 'sort', 'Ταξινόμηση', 'Νεότερες', array( 'quick' => 'Πιο γρήγορες', 'easy' => 'Πιο εύκολες', 'az' => 'Α–Ω' ), '' );

	$o .= '<section class="cv2-wrap rv5-listsec" aria-labelledby="rv5-all-h"><div class="rv5-listhead"><h2 class="cv2-h2" id="rv5-all-h">Όλες οι συνταγές</h2><div class="rv5-sort">' . $sort . '</div></div>'
		. '<div class="rv5-bar" id="rv5-bar"><div class="cv2-tabs rv5-tabs" role="group" aria-label="Κατηγορίες">' . $tabs . '</div>'
		. '<button type="button" class="rv5-fbtn" data-rv5-open aria-expanded="false" aria-controls="rv5-sheet"><span aria-hidden="true">⚙</span> Φίλτρα<span class="rv5-fbtn__n" data-rv5-fn hidden></span></button>'
		. '<div class="rv5-sheet" id="rv5-sheet" data-rv5-sheet><div class="rv5-sheet__head"><strong>Φίλτρα</strong><button type="button" class="rv5-sheet__x" data-rv5-close aria-label="Κλείσιμο">×</button></div>'
		. '<div class="rv5-sheet__f">' . $selects . '</div><div class="rv5-sheet__foot"><button type="button" class="rv5-clear" data-rv5-reset>Καθαρισμός</button><button type="button" class="rv5-see" data-rv5-close>Δείτε <span data-rv5-n>' . $n . '</span> συνταγές</button></div></div>'
		. '<div class="rv5-sheet__bg" data-rv5-close hidden></div></div>'
		. '<div class="rv5-active" data-rv5-active hidden><span class="rv5-active__l">Επιλεγμένα:</span><span class="rv5-active__chips" data-rv5-chips></span><button type="button" class="rv5-clear" data-rv5-reset>Καθαρισμός</button><span class="rv5-active__n" aria-live="polite" data-rv5-status></span></div>';

	/* ── Κάρτες ── */
	$quick = count( array_filter( $rs, fn( $r ) => $r['total'] > 0 && $r['total'] <= 60 ) );
	$cards = '';
	foreach ( $rs as $i => $r ) {
		$cards .= ellada_rv5_card( $r, $i );
		if ( 5 === $i && $n > 8 && $quick ) {
			$cards .= '<div class="rv5-quick" data-rv5-quick><span class="rv5-quick__i" aria-hidden="true">⏱</span><p><strong>Ψάχνετε κάτι γρήγορο;</strong> <span>Συνταγές που είναι έτοιμες σε μία ώρα ή λιγότερο.</span></p>'
				. '<button type="button" data-rv5-set="xronos:60">Έως 1 ώρα · ' . (int) $quick . ' <span aria-hidden="true">→</span></button></div>';
		}
	}
	$o .= '<div class="cv2-grid rv5-grid" data-rv5-grid>' . $cards . '</div>'
		. '<p class="cv2-empty" data-rv5-empty hidden>Καμία συνταγή με αυτά τα φίλτρα. <button type="button" data-rv5-reset>Δείτε όλες τις συνταγές</button></p></section>';

	/* ── CTA ── */
	$contact = get_page_by_path( 'epikoinonia' );
	if ( $contact && 'publish' === $contact->post_status ) {
		$o .= '<section class="cv2-wrap rv5-ctasec"><div class="rv5-cta"><span class="rv5-cta__i" aria-hidden="true">✎</span><div class="rv5-cta__t"><p class="cv2-eyebrow-s">Από τη δική σας κουζίνα</p>'
			. '<h2 class="rv5-cta__h">Έχετε μια συνταγή του τόπου σας;</h2><p>Στείλτε μας τη όπως τη φτιάχνετε· τα υπόλοιπα θα τα γράψουμε μαζί.</p></div>'
			. '<a class="rv5-cta__btn" href="' . esc_url( add_query_arg( 'thema', 'syntagi', get_permalink( $contact ) ) ) . '">Στείλτε τη συνταγή <span aria-hidden="true">→</span></a></div></section>';
	}
	return $o . '</div>';
}

/* Η σελίδα τυπώνεται στη θέση του [ellada_cards source=archive] (μετά το φίλτρο 10 της v4). */
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		static $done = false;
		if ( $done || 'ellada_cards' !== $tag || 'archive' !== ( $attr['source'] ?? '' ) || ! ellada_rv5_on() ) {
			return $out;
		}
		$html = ellada_rv5_html();
		if ( '' === $html ) {
			return $out;
		}
		$done = true;
		return $html;
	},
	40,
	3
);

/* Το παλιό hero και το «discover» δεν τυπώνονται (κρύβονται και με CSS). */
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag ) {
		if ( in_array( $tag, array( 'ellada_archive_intro', 'ellada_recipe_discover' ), true ) && ellada_rv5_on() ) {
			return '';
		}
		return $out;
	},
	11,
	2
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( ellada_rv5_on() ) {
			$classes[] = 'ellada-rv5';
		}
		return $classes;
	}
);

/* Ένα H1: ο τίτλος του template γίνεται <p hidden>. */
add_filter(
	'elementor/frontend/the_content',
	function ( $html ) {
		if ( ! ellada_rv5_on() || false === strpos( $html, 's-arch-title' ) ) {
			return $html;
		}
		return preg_replace( '#<h1([^>]*\bs-arch-title\b[^>]*)>(.*?)</h1>#s', '<p$1 hidden>$2</p>', $html, 1 );
	}
);

add_action(
	'wp_footer',
	function () {
		if ( ! ellada_rv5_on() ) {
			return;
		}
		$page = get_page_by_path( 'oi-syntages-mou' );
		$mine = $page && 'publish' === $page->post_status ? get_permalink( $page ) : '';
		?>
		<script>
		(function () {
			var root = document.querySelector('[data-rv5]');
			if (!root) return;
			var grid = root.querySelector('[data-rv5-grid]'), cards = [].slice.call(grid.querySelectorAll('.rv5-card'));
			var quick = grid.querySelector('[data-rv5-quick]');
			var sel = {}; root.querySelectorAll('select[data-rv5-f]').forEach(function (s) { sel[s.dataset.rv5F] = s; });
			var q = new URLSearchParams(location.search);
			var st = { kat: q.get('kat') || '', perioxi: sel.perioxi ? sel.perioxi.value : '', diatrofi: sel.diatrofi ? sel.diatrofi.value : '', xronos: sel.xronos ? sel.xronos.value : '', prod: '', sort: '' };
			var names = { perioxi: {}, diatrofi: {}, xronos: {} };
			Object.keys(names).forEach(function (k) { if (sel[k]) [].forEach.call(sel[k].options, function (o) { if (o.value) names[k][o.value] = o.textContent.replace(/\s*\(\d+\)$/, ''); }); });
			var catNames = {}; root.querySelectorAll('[data-rv5-cat]').forEach(function (b) { if (b.dataset.rv5Cat) catNames[b.dataset.rv5Cat] = b.firstChild.textContent.trim(); });
			function ok(el) {
				var d = el.dataset;
				if (st.kat && d.cat !== st.kat) return false;
				if (st.perioxi && d.r !== st.perioxi) return false;
				if (st.diatrofi && (' ' + d.diet + ' ').indexOf(' ' + st.diatrofi + ' ') === -1) return false;
				if (st.xronos && !(+d.t > 0 && +d.t <= +st.xronos)) return false;
				if (st.prod && !st.prod.split('|').some(function (p) { return ('|' + d.p + '|').indexOf('|' + p + '|') !== -1; })) return false;
				return true;
			}
			function sortCards() {
				var s = st.sort, list = cards.slice();
				list.sort(function (a, b) {
					if (s === 'quick') return (+a.dataset.t || 9999) - (+b.dataset.t || 9999);
					if (s === 'easy') return (+a.dataset.d || 9) - (+b.dataset.d || 9) || (+a.dataset.t - +b.dataset.t);
					if (s === 'az') return a.dataset.ttl.localeCompare(b.dataset.ttl, 'el');
					return +a.dataset.i - +b.dataset.i;
				});
				list.forEach(function (c, i) { grid.appendChild(c); if (quick && i === 5) grid.appendChild(quick); });
			}
			function apply(push) {
				var n = 0; cards.forEach(function (el) { var v = ok(el); el.hidden = !v; if (v) n++; });
				var filt = ['kat', 'perioxi', 'diatrofi', 'xronos', 'prod'].filter(function (k) { return st[k]; });
				if (quick) quick.hidden = filt.length > 0 || !!st.sort;
				root.querySelector('[data-rv5-empty]').hidden = n > 0;
				root.querySelectorAll('[data-rv5-n]').forEach(function (e) { e.textContent = n; });
				root.querySelectorAll('[data-rv5-cat]').forEach(function (b) { var on = b.dataset.rv5Cat === st.kat; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on); });
				root.querySelectorAll('[data-rv5-reg]').forEach(function (p) { var on = p.dataset.rv5Reg === st.perioxi; p.classList.toggle('is-sel', on); p.setAttribute('aria-pressed', on); });
				root.querySelectorAll('[data-rv5-prod]').forEach(function (b) { var on = b.dataset.rv5Prod === st.prod; b.classList.toggle('is-sel', on); b.setAttribute('aria-pressed', on); });
				['perioxi', 'diatrofi', 'xronos', 'sort'].forEach(function (k) { if (sel[k]) sel[k].value = st[k]; });
				var chips = root.querySelector('[data-rv5-chips]'), act = root.querySelector('[data-rv5-active]');
				chips.innerHTML = '';
				filt.forEach(function (k) {
					var t = k === 'kat' ? catNames[st.kat] : k === 'prod' ? 'Με ' + st.prod.toLowerCase().split('|').join(' & ') : names[k][st[k]];
					var b = document.createElement('button'); b.type = 'button'; b.className = 'rv5-achip'; b.textContent = (t || st[k]) + ' ×';
					b.setAttribute('aria-label', 'Αφαίρεση φίλτρου: ' + (t || st[k])); b.addEventListener('click', function () { st[k] = ''; apply(true); });
					chips.appendChild(b);
				});
				act.hidden = !filt.length;
				root.querySelector('[data-rv5-status]').textContent = filt.length ? (n === 1 ? '1 συνταγή' : n + ' συνταγές') : '';
				var fn = root.querySelector('[data-rv5-fn]'), sc = ['perioxi', 'diatrofi', 'xronos'].filter(function (k) { return st[k]; }).length;
				fn.hidden = !sc; fn.textContent = sc ? ' · ' + sc : '';
				if (push) {
					var p = new URLSearchParams(location.search);
					['kat', 'perioxi', 'diatrofi', 'xronos'].forEach(function (k) { if (st[k]) p.set(k, st[k]); else p.delete(k); });
					var s = p.toString(); history.replaceState(null, '', location.pathname + (s ? '?' + s : '') + location.hash);
				}
			}
			function toBar() { var b = document.getElementById('rv5-bar'); if (!b) return; var t = b.getBoundingClientRect().top; if (t > window.innerHeight * .6 || t < -10) b.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); }
			root.querySelectorAll('[data-rv5-cat]').forEach(function (b) { b.addEventListener('click', function () { st.kat = b.dataset.rv5Cat; apply(true); }); });
			Object.keys(sel).forEach(function (k) { sel[k].addEventListener('change', function () { st[k] = sel[k].value; if (k === 'sort') sortCards(); apply(true); }); });
			root.querySelectorAll('[data-rv5-reg]').forEach(function (p) {
				var go = function () { st.perioxi = st.perioxi === p.dataset.rv5Reg ? '' : p.dataset.rv5Reg; apply(true); toBar(); };
				p.addEventListener('click', go); p.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
			});
			root.querySelectorAll('[data-rv5-prod]').forEach(function (b) { b.addEventListener('click', function () { st.prod = st.prod === b.dataset.rv5Prod ? '' : b.dataset.rv5Prod; apply(true); toBar(); }); });
			root.querySelectorAll('[data-rv5-set]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); var kv = b.dataset.rv5Set.split(':'); st[kv[0]] = kv[1]; apply(true); toBar(); }); });
			root.querySelectorAll('[data-rv5-reset]').forEach(function (b) { b.addEventListener('click', function () { st.kat = st.perioxi = st.diatrofi = st.xronos = st.prod = ''; apply(true); }); });
			// Φύλλο φίλτρων (κινητό).
			var sheet = root.querySelector('[data-rv5-sheet]'), bg = root.querySelector('.rv5-sheet__bg'), ob = root.querySelector('[data-rv5-open]');
			function sheetOpen(v) { sheet.classList.toggle('is-open', v); bg.hidden = !v; ob.setAttribute('aria-expanded', v); document.documentElement.classList.toggle('rv5-lock', v); if (v) { var f = sheet.querySelector('select'); if (f) f.focus(); } else ob.focus(); }
			ob.addEventListener('click', function () { sheetOpen(true); });
			root.querySelectorAll('[data-rv5-close]').forEach(function (b) { b.addEventListener('click', function () { if (sheet.classList.contains('is-open')) sheetOpen(false); }); });
			document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && sheet.classList.contains('is-open')) sheetOpen(false); });
			// Όλη η κάρτα πατιέται.
			cards.forEach(function (c) { c.addEventListener('click', function (e) { if (e.target.closest('a,button')) return; var a = c.querySelector('.cv2-title a'); if (a) { if (e.ctrlKey || e.metaKey) window.open(a.href); else location.href = a.href; } }); });
			// ♡ (κοινό με τις άλλες σελίδες).
			function favs() { try { var f = JSON.parse(localStorage.getItem('ellada-favs') || 'null'); return Array.isArray(f) ? f : []; } catch (e) { return []; } }
			var mine = <?php echo wp_json_encode( $mine ); ?>;
			root.querySelectorAll('[data-cv2-fav]').forEach(function (b) {
				var id = parseInt(b.dataset.cv2Fav, 10);
				function paint() { var on = favs().indexOf(id) !== -1; b.setAttribute('aria-pressed', on); b.firstChild.textContent = on ? '♥' : '♡'; b.classList.toggle('is-on', on); }
				paint();
				b.addEventListener('click', function () {
					var f = favs(), i = f.indexOf(id);
					if (i === -1) f.unshift(id); else f.splice(i, 1);
					try { localStorage.setItem('ellada-favs', JSON.stringify(f.slice(0, 60))); } catch (er) {}
					paint();
					if (i === -1 && mine && !document.querySelector('.ellada-rv4toast')) { var a = document.createElement('a'); a.className = 'ellada-rv4toast'; a.href = mine; a.textContent = 'Αποθηκεύτηκε · Οι συνταγές μου →'; document.body.appendChild(a); setTimeout(function () { a.remove(); }, 3200); }
				});
			});
			apply(false);
		})();
		</script>
		<?php
	},
	40
);
