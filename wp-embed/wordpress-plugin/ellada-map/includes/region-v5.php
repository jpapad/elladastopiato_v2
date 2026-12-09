<?php
/**
 * Σελίδα περιφέρειας v5 (1.57.0) — για περιφέρειες ΧΩΡΙΣ πλήρη οδηγό (`guide_intro`), πίσω από τη λειτουργία
 * «region_v5» (προβολή ?ellada_demo=region5). Σχέδιο: Claude Design «Εξερευνήστε v4 + Περιφέρεια».
 *   - Hero: φωτογραφία (`cover_image`) σε όλο το πλάτος, τίτλος, εισαγωγή, κουμπιά, χάρτης με τους νομούς (links).
 *   - «Με μια ματιά» σε κάρτα που πατάει στο κάτω μέρος της φωτογραφίας.
 *   - «Ο οδηγός γράφεται» ως πρόοδος (νομοί & δήμοι ✓ · πρώτες συνταγές ✓/○ · ο οδηγός ○).
 *   - Οι νομοί σε κάρτες με χάρτη + δήμους· «Τι να φάτε εδώ»· «Δίπλα σας» (γειτονικές περιφέρειες).
 * Το template 118 δεν αλλάζει: το [ellada_guide_hero] τυπώνει όλη τη σελίδα, τα άλλα shortcodes της σελίδας
 * επιστρέφουν κενό και το CSS κρύβει τα υπόλοιπα κομμάτια (body.ellada-r5).
 * Επαναφορά = κλείσιμο του flag.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

/** Είναι ανοιχτή η v5 για αυτή τη σελίδα; (περιφέρεια χωρίς πλήρη οδηγό) */
function ellada_r5_on( $id = 0 ) {
	static $cache = array();
	$id = $id ? (int) $id : (int) get_queried_object_id();
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}
	$on = false;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$demo = ! is_admin() && isset( $_GET['ellada_demo'] ) && 'region5' === $_GET['ellada_demo'];
	if ( $id && ( $demo || ( function_exists( 'ellada_feature' ) && ellada_feature( 'region_v5' ) ) )
		&& 'ellada_location' === get_post_type( $id ) && function_exists( 'ellada_guide_ctx' ) ) {
		$c  = ellada_guide_ctx( $id );
		$on = 'region' === $c['level'] && $c['region'] && ! ellada_guide_has_text( $id );
	}
	$cache[ $id ] = $on;
	return $on;
}

/** Εισαγωγή του hero (εγκεκριμένες φράσεις· αλλιώς γενική). */
function ellada_r5_lead( $region ) {
	$leads = array(
		'Ανατολική Μακεδονία και Θράκη' => 'Από το φαράγγι του Νέστου ως το δέλτα του Έβρου, με τη Θάσο και τη Σαμοθράκη ανοιχτά στο Θρακικό πέλαγος.',
	);
	return $leads[ $region ] ?? 'Κάθε νομός και κάθε δήμος έχει τη σελίδα του. Ξεκινήστε από τον χάρτη και διαλέξτε πού θα πάτε.';
}

/** Γειτονικές περιφέρειες (με σειρά προτίμησης). */
function ellada_r5_neighbors( $region ) {
	$n = array(
		'Ανατολική Μακεδονία και Θράκη' => array( 'Κεντρική Μακεδονία', 'Βόρειο Αιγαίο' ),
		'Κεντρική Μακεδονία'            => array( 'Ανατολική Μακεδονία και Θράκη', 'Δυτική Μακεδονία', 'Θεσσαλία' ),
		'Δυτική Μακεδονία'              => array( 'Κεντρική Μακεδονία', 'Ήπειρος', 'Θεσσαλία' ),
		'Ήπειρος'                       => array( 'Δυτική Μακεδονία', 'Ιόνια Νησιά', 'Θεσσαλία', 'Δυτική Ελλάδα' ),
		'Θεσσαλία'                      => array( 'Κεντρική Μακεδονία', 'Κεντρική Ελλάδα', 'Δυτική Μακεδονία', 'Ήπειρος' ),
		'Ιόνια Νησιά'                   => array( 'Ήπειρος', 'Δυτική Ελλάδα' ),
		'Δυτική Ελλάδα'                 => array( 'Πελοπόννησος', 'Ιόνια Νησιά', 'Κεντρική Ελλάδα', 'Ήπειρος' ),
		'Κεντρική Ελλάδα'               => array( 'Θεσσαλία', 'Αττική', 'Δυτική Ελλάδα' ),
		'Αττική'                        => array( 'Κεντρική Ελλάδα', 'Πελοπόννησος', 'Νότιο Αιγαίο' ),
		'Πελοπόννησος'                  => array( 'Δυτική Ελλάδα', 'Αττική', 'Κρήτη' ),
		'Βόρειο Αιγαίο'                 => array( 'Ανατολική Μακεδονία και Θράκη', 'Νότιο Αιγαίο' ),
		'Νότιο Αιγαίο'                  => array( 'Κρήτη', 'Αττική', 'Βόρειο Αιγαίο' ),
		'Κρήτη'                         => array( 'Νότιο Αιγαίο', 'Πελοπόννησος' ),
	);
	return array_slice( $n[ $region ] ?? array(), 0, 2 );
}

/** Σύντομο όνομα περιφέρειας για τη διαδρομή. */
function ellada_r5_short( $region ) {
	return 'Ανατολική Μακεδονία και Θράκη' === $region ? 'Α. Μακεδονία & Θράκη' : $region;
}

/**
 * Χάρτης της περιφέρειας με τους νομούς (ίδιο πλαίσιο για όλους).
 *
 * @param string $region    Περιφέρεια.
 * @param string $highlight Νομός σε τόνο ('' = όλοι).
 * @param bool   $hero      Με links και ονόματα (hero).
 */
function ellada_r5_map( $region, $highlight = '', $hero = false ) {
	static $geo = array();
	$pm    = function_exists( 'ellada_prefectures_mini' ) ? ellada_prefectures_mini() : array();
	$prefs = ellada_guide_region_prefs()[ $region ] ?? array();
	if ( ! $prefs || ! $pm ) {
		return '';
	}
	if ( ! isset( $geo[ $region ] ) ) {
		$minx = $miny = INF;
		$maxx = $maxy = -INF;
		$cent = array();
		foreach ( $prefs as $p ) {
			if ( empty( $pm[ $p ] ) ) {
				continue;
			}
			preg_match_all( '/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $pm[ $p ], $m );
			$xs = array_map( 'floatval', $m[1] );
			$ys = array_map( 'floatval', $m[2] );
			if ( ! $xs ) {
				continue;
			}
			$minx = min( $minx, min( $xs ) );
			$maxx = max( $maxx, max( $xs ) );
			$miny = min( $miny, min( $ys ) );
			$maxy = max( $maxy, max( $ys ) );
			// Κέντρο του μεγαλύτερου κομματιού ≈ μέσος όρος των σημείων του πρώτου υπο-σχήματος.
			$first      = preg_split( '/M/', $pm[ $p ], -1, PREG_SPLIT_NO_EMPTY );
			$best       = '';
			foreach ( $first as $part ) {
				if ( strlen( $part ) > strlen( $best ) ) {
					$best = $part;
				}
			}
			preg_match_all( '/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $best, $mm );
			$cent[ $p ] = array( array_sum( array_map( 'floatval', $mm[1] ) ) / max( 1, count( $mm[1] ) ), array_sum( array_map( 'floatval', $mm[2] ) ) / max( 1, count( $mm[2] ) ) );
		}
		if ( INF === $minx ) {
			return '';
		}
		$w             = $maxx - $minx;
		$h             = $maxy - $miny;
		$pad           = max( $w, $h ) * 0.05;
		$geo[ $region ] = array( sprintf( '%.2f %.2f %.2f %.2f', $minx - $pad, $miny - $pad, $w + 2 * $pad, $h + 2 * $pad ), max( $w, $h ), $cent );
	}
	list( $vb, $size, $cent ) = $geo[ $region ];
	$body   = '';
	$labels = '';
	foreach ( $prefs as $p ) {
		if ( empty( $pm[ $p ] ) ) {
			continue;
		}
		$on   = ! $highlight || $highlight === $p;
		$path = '<path d="' . esc_attr( $pm[ $p ] ) . '"/>';
		if ( $hero ) {
			$pid   = ellada_guide_page( 'prefecture', $p );
			$title = ellada_guide_prefecture_title( $p );
			$body .= $pid
				? sprintf( '<a href="%s" class="is-on" aria-label="%s"><title>%s</title>%s</a>', esc_url( get_permalink( $pid ) ), esc_attr( $title ), esc_html( $title ), $path )
				: '<g class="is-on">' . $path . '</g>';
			if ( isset( $cent[ $p ] ) && count( $prefs ) <= 8 ) { // πολλοί μικροί νομοί (νησιά) → μόνο tooltip
				$labels .= sprintf( '<text x="%.1f" y="%.1f">%s</text>', $cent[ $p ][0], $cent[ $p ][1], esc_html( $title ) );
			}
		} else {
			$body .= '<g class="' . ( $on ? 'is-on' : 'is-off' ) . '">' . $path . '</g>';
		}
	}
	$fs = $size / 30;
	return sprintf(
		'<svg class="r5-map%s" viewBox="%s" %s>%s%s</svg>',
		$hero ? ' is-hero' : '',
		esc_attr( $vb ),
		$hero ? 'role="group" aria-label="' . esc_attr( 'Οι νομοί: ' . $region ) . '"' : 'aria-hidden="true"',
		$body,
		$labels ? '<g class="r5-labels" aria-hidden="true" font-size="' . esc_attr( round( $fs, 2 ) ) . '">' . $labels . '</g>' : ''
	);
}

/** Η σελίδα. */
function ellada_r5_html( $id ) {
	ellada_front_style();
	$c       = ellada_guide_ctx( $id );
	$region  = $c['region'];
	$pages   = ellada_guide_pages();
	$prefs   = ellada_guide_region_prefs()[ $region ] ?? array();
	$munis   = ellada_guide_muni_counts();
	$nmun    = array_sum( array_map( fn( $p ) => $munis[ $p ] ?? 0, $prefs ) );
	$a       = ellada_guide_areas()['regions'][ $region ] ?? array();
	$contact = get_page_by_path( 'epikoinonia', OBJECT, 'page' );
	$curl    = $contact && 'publish' === $contact->post_status ? get_permalink( $contact ) : '';

	/* Συνταγές της περιφέρειας */
	$rids = get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => 7,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_ellada_region', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $region, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	$nrec = count( $rids );

	/* Hero */
	$cover  = (int) get_post_meta( $id, 'cover_image', true );
	$imgurl = $cover ? wp_get_attachment_image_url( $cover, 'full' ) : '';
	$credit = ( $imgurl && function_exists( 'ellada_photo_credit_text' ) ) ? ellada_photo_credit_text( $cover ) : '';
	$img    = $imgurl ? wp_get_attachment_image( $cover, 'full', false, array( 'class' => 'r5-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw', 'decoding' => 'async' ) ) : '';
	$nprefs = count( $prefs );
	$sum    = sprintf( '%d %s · %d δήμοι', $nprefs, 1 === $nprefs ? 'νομός' : 'νομοί', $nmun );

	$html  = '<div class="r5">';
	$html .= '<section class="r5-hero' . ( $img ? ' has-img' : '' ) . '">' . $img . '<div class="r5-wrap r5-hero__in"><div class="r5-hero__text">';
	$html .= '<nav class="r5-crumbs" aria-label="Διαδρομή"><ol><li><a href="' . esc_url( home_url( '/odigos/' ) ) . '">Εξερευνήστε</a></li><li><span aria-current="page">' . esc_html( ellada_r5_short( $region ) ) . '</span></li></ol></nav>';
	$html .= '<p class="r5-eyebrow is-gold">Περιφέρεια · ' . esc_html( $sum ) . '</p>';
	$title = get_the_title( $id );
	$html .= '<h1 class="r5-title">' . ( preg_match( '/^(.+?)\s+και\s+(.+)$/u', $title, $tm ) ? esc_html( $tm[1] ) . ' <span>&amp; ' . esc_html( $tm[2] ) . '</span>' : esc_html( $title ) ) . '</h1>';
	$html .= '<p class="r5-lead">' . esc_html( ellada_r5_lead( $region ) ) . '</p>';
	$html .= '<p class="r5-btns"><a class="r5-btn is-gold" href="#nomoi">' . esc_html( sprintf( 1 === $nprefs ? 'Ο νομός' : 'Οι %d νομοί', $nprefs ) ) . ' <span aria-hidden="true">↓</span></a>'
		. ( $nrec ? '<a class="r5-btn is-line" href="#fagito">' . esc_html( sprintf( 1 === $nrec ? '%d συνταγή' : '%d συνταγές', $nrec ) ) . ' <span aria-hidden="true">↓</span></a>' : '' ) . '</p>';
	$html .= '</div>';
	$map   = ellada_r5_map( $region, '', true );
	if ( $map ) {
		$html .= '<div class="r5-hero__map"><p class="r5-eyebrow">Πατήστε έναν νομό</p>' . $map . '</div>';
	}
	$html .= '</div>' . ( $credit ? '<p class="r5-credit">Φωτ.: ' . $credit . '</p>' : '' ) . '</section>';

	/* Με μια ματιά */
	$facts = array_filter(
		array(
			'Έκταση'          => ! empty( $a['km2'] ) ? ellada_guide_num( $a['km2'] ) . ' τ.χλμ.' : '',
			'Νομοί'           => (string) ( $a['prefectures'] ?? '' ),
			'Δήμοι'           => (string) ( $a['municipalities'] ?? '' ),
			'Οικισμοί'        => ! empty( $a['settlements'] ) ? ellada_guide_num( $a['settlements'] ) : '',
			'Μεγαλύτερη πόλη' => (string) ( $a['largest'] ?? '' ),
		),
		'strlen'
	);
	if ( $facts ) {
		$html .= '<div class="r5-wrap r5-glance"><h2 class="screen-reader-text">Με μια ματιά</h2><dl>';
		foreach ( $facts as $k => $v ) {
			$html .= '<div><dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
		}
		$html .= '</dl></div>';
	}

	/* Ο οδηγός γράφεται */
	$names = array_map( fn( $r ) => preg_split( '/\s+/u', get_the_title( $r ) )[0], array_slice( $rids, 0, 3 ) );
	$steps = array(
		array( true, 'Νομοί &amp; δήμοι', sprintf( '%d %s, %d δήμοι με δική τους σελίδα', $nprefs, 1 === $nprefs ? 'νομός' : 'νομοί', $nmun ) ),
		array( $nrec > 0, $nrec ? 'Πρώτες συνταγές' : 'Οι πρώτες συνταγές', $nrec ? implode( ', ', array_map( 'esc_html', $names ) ) : 'Έχετε μια συνταγή από εδώ; Στείλτε τη μας' ),
		array( false, 'Ο οδηγός', 'Τι να δείτε, τι να φάτε, πότε να πάτε' ),
	);
	$done  = count( array_filter( $steps, fn( $s ) => $s[0] ) );
	$crete = $pages['region']['Κρήτη'] ?? 0;
	$html .= '<section class="r5-wrap r5-sec r5-prog-sec"><div class="r5-prog"><div class="r5-prog__head"><div><p class="r5-eyebrow is-gold">Σε εξέλιξη</p><h2 class="r5-h is-light">Ο οδηγός της περιοχής γράφεται</h2></div>'
		. ( $crete && ellada_guide_has_text( $crete ) ? '<a class="r5-prog__link" href="' . esc_url( get_permalink( $crete ) ) . '">Δείτε έναν έτοιμο οδηγό: Κρήτη <span aria-hidden="true">→</span></a>' : '' ) . '</div><ol class="r5-steps">';
	foreach ( $steps as $i => $s ) {
		$txt   = ( ! $s[0] && 1 === $i && $curl ) ? '<a href="' . esc_url( add_query_arg( 'thema', 'syntagi', $curl ) ) . '">' . $s[2] . '</a>' : $s[2];
		$html .= '<li class="' . ( $s[0] ? 'is-done' : 'is-now' ) . '"><span class="r5-dot" aria-hidden="true"></span><span><strong>' . $s[1] . ( $s[0] ? '' : ' · γράφεται' ) . '</strong><span>' . $txt . '</span></span>'
			. '<span class="screen-reader-text">' . ( $s[0] ? '(έτοιμο)' : '(σε εξέλιξη)' ) . '</span></li>';
	}
	$html .= sprintf( '</ol><div class="r5-bar" role="img" aria-label="%s"><span style="width:%d%%"></span></div></div></section>', esc_attr( sprintf( '%d από 3 βήματα έτοιμα', $done ) ), (int) round( 100 * $done / 3 ) );

	/* Οι νομοί */
	if ( $prefs ) {
		$cards = '';
		foreach ( $prefs as $p ) {
			$pid  = $pages['prefecture'][ $p ] ?? 0;
			$name = ellada_guide_prefecture_title( $p );
			$ml   = array();
			foreach ( $pages['municipality'] as $k => $mid ) {
				$parts = explode( '|', $k );
				if ( $parts[0] === $p ) {
					$ml[ preg_replace( '/^Δήμος\s+/u', '', get_the_title( $mid ) ) ] = $mid;
				}
			}
			uksort( $ml, 'strcoll' );
			$chips = '';
			foreach ( $ml as $mn => $mid ) {
				$chips .= '<a class="r5-chip" href="' . esc_url( get_permalink( $mid ) ) . '">' . esc_html( $mn ) . '</a>';
			}
			$n      = count( $ml );
			$cards .= '<article class="r5-pref"><div class="r5-pref__map">' . ellada_r5_map( $region, $p ) . '</div>'
				. '<div class="r5-pref__head"><h3 class="r5-pref__name">' . ( $pid ? '<a class="r5-pref__link" href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . '</h3>'
				. '<span class="r5-pref__n">' . esc_html( sprintf( 1 === $n ? '%d δήμος' : '%d δήμοι', $n ) ) . '</span></div>'
				. ( $chips ? '<p class="r5-pref__ml"><span class="r5-pref__ml-l">' . ( 1 === $n ? 'Δήμος' : 'Δήμοι' ) . '</span>' . $chips . '</p>' : '' ) . '</article>';
		}
		$html .= '<section class="r5-wrap r5-sec" id="nomoi"><p class="r5-eyebrow">Τόπος τόπος</p><h2 class="r5-h">' . ( 1 === $nprefs ? 'Ο <span>νομός</span>' : sprintf( 'Οι %d <span>νομοί</span>', $nprefs ) ) . '</h2><div class="r5-prefs">' . $cards . '</div></section>';
	}

	/* Τι να φάτε εδώ */
	$rc = '';
	foreach ( $rids as $r ) {
		$thumb = get_the_post_thumbnail( $r, 'medium_large', array( 'class' => 'r5-rec__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 100vw, 290px' ) );
		$loc   = (int) get_post_meta( $r, 'location', true );
		$lc    = $loc ? ellada_guide_ctx( $loc ) : array();
		$hl    = ( $lc && 'region' !== $lc['level'] && ! empty( $lc['pref'] ) ) ? $lc['pref'] : '';
		$place = $hl ? ellada_g4_place( $r ) : ellada_r5_short( $region );
		if ( ! $thumb ) {
			$thumb = '<span class="r5-rec__ph" aria-hidden="true">' . ellada_r5_map( $region, $hl ) . '</span>';
		}
		$tm   = (int) get_post_meta( $r, '_ellada_total_time', true );
		$df   = function_exists( 'get_field' ) ? get_field( 'difficulty', $r ) : '';
		$df   = is_array( $df ) ? ( $df['label'] ?? '' ) : '';
		$occ  = get_the_terms( $r, 'recipe_occasion' );
		$occ  = ( $occ && ! is_wp_error( $occ ) ) ? $occ[0]->name : '';
		$meta = array_filter( array( $tm && function_exists( 'ellada_minutes' ) ? '⏱ ' . ellada_minutes( $tm ) : '', $df ) );
		$rc  .= '<a class="r5-rec" href="' . esc_url( get_permalink( $r ) ) . '"><span class="r5-rec__top">' . $thumb . ( $occ ? '<span class="r5-rec__tag">✦ ' . esc_html( $occ ) . '</span>' : '' ) . '</span>'
			. '<span class="r5-rec__body"><span class="r5-rec__p">' . esc_html( $place ) . '</span><span class="r5-rec__t">' . esc_html( get_the_title( $r ) ) . '</span>'
			. ( $meta ? '<span class="r5-rec__m">' . esc_html( implode( ' · ', $meta ) ) . '</span>' : '' ) . '</span></a>';
	}
	if ( $curl ) {
		$rc .= '<a class="r5-rec is-send" href="' . esc_url( add_query_arg( 'thema', 'syntagi', $curl ) ) . '"><span class="r5-rec__ico" aria-hidden="true">🍲</span><span class="r5-rec__t">Έχετε μια συνταγή από εδώ;</span><span class="r5-rec__m">Της γιαγιάς, του χωριού, του πανηγυριού. Στείλτε τη μας <span aria-hidden="true">→</span></span></a>';
	}
	if ( $rc ) {
		$all   = add_query_arg( 'perioxi', rawurlencode( $region ), get_post_type_archive_link( 'ellada_recipe' ) );
		$html .= '<section class="r5-sec is-sand" id="fagito"><div class="r5-wrap"><div class="r5-head"><div><p class="r5-eyebrow">Ταξίδι με το πιρούνι</p><h2 class="r5-h">Τι να φάτε <span class="is-terra">εδώ</span></h2></div>'
			. ( $nrec ? '<a class="r5-all" href="' . esc_url( $all ) . '">Όλες οι συνταγές της περιοχής <span aria-hidden="true">→</span></a>' : '' ) . '</div><div class="r5-recs">' . $rc . '</div></div></section>';
	}

	/* Δίπλα σας */
	$nb = '';
	foreach ( ellada_r5_neighbors( $region ) as $n ) {
		$nid = $pages['region'][ $n ] ?? 0;
		if ( ! $nid ) {
			continue;
		}
		$ncov = (int) get_post_meta( $nid, 'cover_image', true );
		$ncnt = function_exists( 'ellada_region_recipe_count' ) ? (int) ellada_region_recipe_count( $n ) : 0;
		$sub  = ellada_guide_has_text( $nid ) ? 'Πλήρης οδηγός' : ( $ncnt ? sprintf( 1 === $ncnt ? '%d συνταγή' : '%d συνταγές', $ncnt ) : 'Ο οδηγός γράφεται' );
		$nb  .= '<a class="r5-nb" href="' . esc_url( get_permalink( $nid ) ) . '">' . ( $ncov ? wp_get_attachment_image( $ncov, 'medium_large', false, array( 'class' => 'r5-nb__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 100vw, 390px' ) ) : '' )
			. '<span class="r5-nb__b"><span class="r5-nb__s">' . esc_html( $sub ) . '</span><span class="r5-nb__n">' . esc_html( $n ) . ' <span aria-hidden="true">→</span></span></span></a>';
	}
	$nb   .= '<a class="r5-nb is-all" href="' . esc_url( home_url( '/odigos/' ) ) . '"><span class="r5-nb__b"><span class="r5-nb__s">Όλος ο οδηγός</span><span class="r5-nb__n">Οι 13 περιφέρειες <span aria-hidden="true">→</span></span></span></a>';
	$html .= '<section class="r5-wrap r5-sec r5-last"><p class="r5-eyebrow">Συνεχίστε το ταξίδι</p><h2 class="r5-h">Δίπλα <span>σας</span></h2><div class="r5-nbs">' . $nb . '</div></section>';

	return $html . '</div>';
}

/* Το [ellada_guide_hero] τυπώνει όλη τη σελίδα· τα υπόλοιπα shortcodes του template σωπαίνουν. */
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( false !== $out || ! in_array( $tag, array( 'ellada_guide_hero', 'ellada_guide_crumbs', 'ellada_location_guide', 'ellada_guide', 'ellada_cards', 'ellada_area_map' ), true ) ) {
			return $out;
		}
		$id = function_exists( 'ellada_ctx_id' ) ? ellada_ctx_id( (array) $attr ) : get_the_ID();
		if ( ! ellada_r5_on( $id ) ) {
			return $out;
		}
		if ( 'ellada_cards' === $tag && 'area' !== ( $attr['source'] ?? '' ) ) {
			return $out;
		}
		return 'ellada_guide_hero' === $tag ? ellada_r5_html( $id ) : '';
	},
	9,
	3
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_singular( 'ellada_location' ) && ellada_r5_on() ) {
			$classes[] = 'ellada-r5';
		}
		return $classes;
	}
);

/* Προφόρτωση της φωτογραφίας του hero (LCP). */
add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'ellada_location' ) || ! ellada_r5_on() ) {
			return;
		}
		$cover = (int) get_post_meta( get_queried_object_id(), 'cover_image', true );
		$src   = $cover ? wp_get_attachment_image_src( $cover, 'full' ) : false;
		if ( $src ) {
			$set = wp_get_attachment_image_srcset( $cover, 'full' );
			printf( '<link rel="preload" as="image" href="%s"%s fetchpriority="high">' . "\n", esc_url( $src[0] ), $set ? ' imagesrcset="' . esc_attr( $set ) . '" imagesizes="100vw"' : '' );
		}
	},
	2
);
