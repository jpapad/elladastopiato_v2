<?php
/**
 * Αρχική v3b (1.49.0): «Τι τρώμε τον …» και «Οι 13 περιφέρειες», πίσω από τη λειτουργία «home_v3b»
 * (προβολή ?ellada_demo=home3b). Το Elementor 163 δεν αλλάζει: αλλάζει μόνο η έξοδος των shortcodes
 * [ellada_season] και [ellada_region_index] στην αρχική.
 *
 *   - Εποχή: λωρίδα μηνών · πετρόλ κάρτα «Αυτές τις μέρες» (γιορτή/νηστεία + μέρες που μένουν) ·
 *     «Στον πάγκο» (λαχανικά / φρούτα, με κουκκίδα όσα έχουν συνταγή → αναζήτηση) ·
 *     3 μικρές κάρτες συνταγών με το υλικό της εποχής («με λάχανο»), χωρίς όσες είναι στις Πρόσφατες.
 *   - Περιφέρειες: «N / 13 έχουν ήδη συνταγές» + μπάρα · κάρτες με φωτογραφία για όσες έχουν συνταγές
 *     (πρώτα η φωτογραφία εξωφύλλου `cover_image` της περιφέρειας, αλλιώς φωτογραφία συνταγής της,
 *     αλλιώς πετρόλ με τα αρχικά) · οι υπόλοιπες σε μία γραμμή «Οδηγός έτοιμος, συνταγές σύντομα».
 */

defined( 'ABSPATH' ) || exit;

function ellada_home_v3b() {
	if ( is_admin() ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['ellada_demo'] ) && 'home3b' === $_GET['ellada_demo'] ) {
		return true;
	}
	return function_exists( 'ellada_feature' ) && ellada_feature( 'home_v3b' );
}

/** Οι συνταγές που δείχνουν οι «Πρόσφατες» της αρχικής (για να μην επαναλαμβάνονται αλλού). */
function ellada_h3b_used_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array();
		if ( function_exists( 'ellada_featured_recipe_id' ) && ellada_featured_recipe_id() ) {
			$ids[] = ellada_featured_recipe_id();
		}
		if ( function_exists( 'ellada_recipe_query_args' ) ) {
			$qa = ellada_recipe_query_args( 'latest', 0, 5 );
			if ( $ids ) {
				$qa['post__not_in'] = $ids;
			}
			$ids = array_merge( $ids, wp_list_pluck( ( new WP_Query( $qa ) )->posts, 'ID' ) );
		}
	}
	return $ids;
}

/** Ποια υλικά της εποχής έχει μια συνταγή (ονόματα του ημερολογίου, με τη σειρά που βρέθηκαν). */
function ellada_h3b_matches( $id, $month ) {
	list( $fruits, $veg ) = ellada_season_calendar()[ $month ];
	$stems = array_intersect_key( ellada_season_produce(), array_flip( array_merge( $veg, $fruits ) ) );
	$text  = '';
	foreach ( array_filter( (array) get_field( 'ingredients', $id ), 'is_array' ) as $row ) {
		$text .= ' ' . ( $row['item'] ?? '' );
	}
	$text = ellada_search_norm( get_the_title( $id ) . ' ' . $text );
	$hits = array();
	foreach ( $stems as $name => $stem ) {
		if ( preg_match( '/(?:^|[^\p{L}])(?:' . $stem . ')/u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			$hits[ $name ] = $m[0][1];
		}
	}
	asort( $hits );
	return array_keys( $hits );
}

/** Τα υλικά του μήνα που έχουν τουλάχιστον μία συνταγή (κρατιέται 12 ώρες). */
function ellada_h3b_produce_with_recipes( $month ) {
	$key   = 'ellada_h3b_prod_' . $month;
	$cache = get_transient( $key );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$have = array();
	foreach ( ellada_season_recipes( $month, 200 ) as $rid ) {
		foreach ( ellada_h3b_matches( $rid, $month ) as $name ) {
			$have[ $name ] = 1;
		}
	}
	set_transient( $key, $have, 12 * HOUR_IN_SECONDS );
	return $have;
}
add_action(
	'save_post_ellada_recipe',
	function () {
		for ( $i = 1; $i <= 12; $i++ ) {
			delete_transient( 'ellada_h3b_prod_' . $i );
		}
	}
);

/** Μέρες ως την επόμενη μεγάλη μέρα της περιόδου: [μέρες, «ως τα Χριστούγεννα»] ή null. */
function ellada_h3b_countdown( DateTimeImmutable $now, $occ_title ) {
	$y      = (int) $now->format( 'Y' );
	$today  = $now->setTime( 0, 0 );
	$easter = ellada_orthodox_easter( $y );
	$target = null;
	$label  = '';
	switch ( $occ_title ) {
		case 'Σαραντάμερο':
			$target = new DateTimeImmutable( $y . '-12-25', wp_timezone() );
			$label  = 'ως τα Χριστούγεννα';
			break;
		case 'Απόκριες':
			$target = $easter->modify( '-48 days' );
			$label  = 'ως την Καθαρά Δευτέρα';
			break;
		case 'Σαρακοστή':
		case 'Μεγάλη Εβδομάδα':
			$target = $easter;
			$label  = 'ως το Πάσχα';
			break;
		case 'Δεκαπενταύγουστος':
			$target = new DateTimeImmutable( $y . '-08-15', wp_timezone() );
			$label  = 'ως τη γιορτή της Παναγίας';
			break;
	}
	if ( ! $target ) {
		return null;
	}
	$days = (int) round( ( $target->setTime( 0, 0 )->getTimestamp() - $today->getTimestamp() ) / DAY_IN_SECONDS );
	return $days > 0 ? array( $days, ( 1 === $days ? 'μέρα ' : 'μέρες ' ) . $label ) : null;
}

/** Μικρή οριζόντια κάρτα συνταγής με το υλικό της εποχής. */
function ellada_h3b_rcard( $id, $month ) {
	$hits = array_map( fn( $n ) => mb_strtolower( $n, 'UTF-8' ), array_slice( ellada_h3b_matches( $id, $month ), 0, 2 ) );
	$tag  = $hits ? 'με ' . implode( ' & ', $hits ) : '';
	if ( has_term( 'nistisimo', 'recipe_diet', $id ) ) {
		$tag .= ( $tag ? ' · ' : '' ) . 'νηστίσιμη';
	}
	$img = get_the_post_thumbnail( $id, 'thumbnail', array( 'class' => 'h3s-rimg', 'loading' => 'lazy', 'alt' => '' ) );
	if ( ! $img ) {
		$img = '<span class="h3s-rimg is-ph" aria-hidden="true"><span class="ellada-card__ph-mark"></span></span>';
	}
	$diffs = array( 'easy' => 'Εύκολη', 'medium' => 'Μέτρια', 'hard' => 'Απαιτητική' );
	$d     = ellada_select_value( get_post_meta( $id, 'difficulty', true ) );
	$meta  = array_filter( array( ellada_minutes( (int) get_post_meta( $id, 'prep_time', true ) + (int) get_post_meta( $id, 'cook_time', true ) ), $diffs[ $d ] ?? '', ellada_h3_region( $id ) ) );
	return sprintf(
		'<a class="h3s-rcard" href="%s">%s<span class="h3s-rbody">%s<b class="h3s-rtitle">%s</b><span class="h3s-rmeta">%s</span></span></a>',
		esc_url( get_permalink( $id ) ),
		$img,
		$tag ? '<span class="h3s-rtag">' . esc_html( $tag ) . '</span>' : '',
		esc_html( get_the_title( $id ) ),
		esc_html( implode( ' · ', $meta ) )
	);
}

/** Η νέα ενότητα «Τι τρώμε τον …». */
function ellada_h3b_season( $orig ) {
	$head = preg_match( '/^.*?<\/(?:header|div)>\s*(?=<div class="ellada-season)/s', $orig, $mm ) ? $mm[0] : '';
	if ( '' === $head ) {
		return $orig;
	}
	ellada_front_style();
	$now   = current_datetime();
	$m     = (int) $now->format( 'n' );
	$names = array( 1 => 'ΙΑΝ', 'ΦΕΒ', 'ΜΑΡ', 'ΑΠΡ', 'ΜΑΪ', 'ΙΟΥΝ', 'ΙΟΥΛ', 'ΑΥΓ', 'ΣΕΠ', 'ΟΚΤ', 'ΝΟΕ', 'ΔΕΚ' );

	$strip = '';
	for ( $i = 1; $i <= 12; $i++ ) {
		$dist   = min( abs( $i - $m ), 12 - abs( $i - $m ) );
		$strip .= sprintf( '<li class="%s" style="--o:%d">%s</li>', $i === $m ? 'is-now' : ( $dist > 3 ? 'is-far' : '' ), ( $i - $m + 15 ) % 12, $names[ $i ] );
	}
	$strip = '<ol class="h3s-months" aria-hidden="true">' . $strip . '</ol>';
	$head  = preg_replace( '/<\/(header|div)>\s*$/', $strip . '</$1>', $head, 1 );

	// Αυτές τις μέρες.
	$occ  = ellada_season_occasion( $now );
	$arch = get_post_type_archive_link( 'ellada_recipe' );
	if ( $occ ) {
		$col  = ellada_collection_by_theme( $occ[2] );
		$cd   = ellada_h3b_countdown( $now, $occ[0] );
		$eyb  = 'Αυτές τις μέρες';
		$ttl  = $occ[0];
		$txt  = $occ[1];
		$fast = in_array( 'fasting', $occ[2], true );
	} else {
		$col  = ellada_collection_by_theme( array( ellada_season_of_month( $m ) ) );
		$cd   = null;
		$eyb  = 'Η εποχή';
		$ttl  = array( 'winter' => 'Χειμώνας', 'spring' => 'Άνοιξη', 'summer' => 'Καλοκαίρι', 'autumn' => 'Φθινόπωρο' )[ ellada_season_of_month( $m ) ];
		$txt  = 'Τα φρούτα και τα λαχανικά του μήνα, και οι συνταγές που τα έχουν.';
		$fast = false;
	}
	$btns = '';
	if ( $col ) {
		$btns .= sprintf( '<a class="h3s-btn" href="%s">%s <span aria-hidden="true">→</span></a>', esc_url( get_permalink( $col ) ), esc_html( get_the_title( $col ) ) );
	}
	$nist = get_term_by( 'slug', 'nistisimo', 'recipe_diet' );
	if ( $fast && $nist && $nist->count ) {
		$btns .= sprintf( '<a class="%s" href="%s">Νηστίσιμες συνταγές <span aria-hidden="true">→</span></a>', $col ? 'h3s-link' : 'h3s-btn', esc_url( add_query_arg( 'diatrofi', 'nistisimo', $arch ) ) );
	}
	$card = sprintf(
		'<div class="h3s-occ"><p class="h3s-eyebrow">%s</p><h3 class="h3s-occtitle">%s</h3><p class="h3s-occtext">%s</p>%s%s</div>',
		esc_html( $eyb ),
		esc_html( $ttl ),
		esc_html( $txt ),
		$cd ? sprintf( '<p class="h3s-count"><b>%d</b><span>%s</span></p>', $cd[0], esc_html( $cd[1] ) ) : '',
		$btns ? '<div class="h3s-btns">' . $btns . '</div>' : ''
	);

	// Στον πάγκο.
	list( $fruits, $veg ) = ellada_season_calendar()[ $m ];
	$have  = ellada_h3b_produce_with_recipes( $m );
	$chips = function ( $items ) use ( $have ) {
		usort( $items, fn( $a, $b ) => ( isset( $have[ $b ] ) ? 1 : 0 ) - ( isset( $have[ $a ] ) ? 1 : 0 ) );
		$out = '';
		foreach ( $items as $i ) {
			$out .= isset( $have[ $i ] )
				? sprintf( '<li class="is-on"><a href="%s">%s <span class="h3s-dot" aria-label="(με συνταγή)">●</span></a></li>', esc_url( home_url( '/?s=' . rawurlencode( mb_strtolower( $i, 'UTF-8' ) ) ) ), esc_html( $i ) )
				: '<li>' . esc_html( $i ) . '</li>';
		}
		return '<ul class="h3s-chips">' . $out . '</ul>';
	};
	$months = array( 1 => 'Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο' );
	$bench  = sprintf(
		'<div class="h3s-bench"><div class="h3s-bhead"><h3>Στον πάγκο τον %s</h3>%s</div><p class="h3s-glabel">Λαχανικά</p>%s<p class="h3s-glabel">Φρούτα &amp; καρποί</p>%s</div>',
		esc_html( $months[ $m ] ),
		$have ? '<span class="h3s-legend"><span class="h3s-dot" aria-hidden="true">●</span> με συνταγή</span>' : '',
		$chips( $veg ),
		$chips( $fruits )
	);

	// Με υλικά της εποχής (χωρίς όσες είναι ήδη στις Πρόσφατες / συνταγή της εβδομάδας).
	$used = ellada_h3b_used_ids();
	$all  = ellada_season_recipes( $m, 30 );
	$pick = array_values( array_diff( $all, $used ) );
	if ( count( $pick ) < 3 ) {
		$pick = array_values( array_unique( array_merge( $pick, $all ) ) );
	}
	$pick = array_slice( $pick, 0, 3 );
	$GLOBALS['ellada_h3b_season_ids'] = $pick;
	$list = '';
	if ( $pick ) {
		$list = '<div class="h3s-recipes"><div class="h3s-bhead"><h3>Με υλικά της εποχής</h3></div>' . implode( '', array_map( fn( $r ) => ellada_h3b_rcard( $r, $m ), $pick ) ) . '</div>';
	}

	return $head . '<div class="h3s-grid' . ( $list ? '' : ' is-two' ) . '">' . $card . $bench . $list . '</div>';
}

/** Φωτογραφία για την κάρτα μιας περιφέρειας: εξώφυλλο, αλλιώς συνταγή της (που δεν έχει ήδη μπει). */
function ellada_h3b_region_img( $name, $page, array &$taken ) {
	$cover = $page ? (int) get_post_meta( $page, 'cover_image', true ) : 0;
	if ( $cover && wp_get_attachment_image_url( $cover, 'medium_large' ) ) {
		$GLOBALS['ellada_h3b_covers'][ $name ] = $cover;
		return wp_get_attachment_image( $cover, 'medium_large', false, array( 'class' => 'h3r-img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 767px) 50vw, 400px' ) );
	}
	$ids = get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array( 'key' => '_ellada_region', 'value' => $name ),
				array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ),
			),
		)
	);
	if ( ! $ids ) {
		return '';
	}
	$used = ellada_h3b_used_ids();
	usort( $ids, fn( $a, $b ) => ( in_array( $a, $used, true ) ? 1 : 0 ) - ( in_array( $b, $used, true ) ? 1 : 0 ) );
	$rid = $ids[0];
	foreach ( $ids as $c ) {
		if ( ! isset( $taken[ $c ] ) ) {
			$rid = $c;
			break;
		}
	}
	$taken[ $rid ] = 1;
	return get_the_post_thumbnail( $rid, 'medium_large', array( 'class' => 'h3r-img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 767px) 50vw, 400px' ) );
}

/** Η νέα ενότητα «Οι 13 περιφέρειες». */
function ellada_h3b_regions() {
	ellada_front_style();
	$names = ellada_map_region_names();
	$short = array( 'Ανατολική Μακεδονία και Θράκη' => 'Α. Μακεδονία & Θράκη' );
	$tiles = '';
	$soon  = '';
	$on    = 0;
	$taken = array();
	foreach ( $names as $name ) {
		$n    = ellada_region_recipe_count( $name );
		$page = ellada_region_page( $name );
		$lbl  = $short[ $name ] ?? $name;
		if ( ! $n ) {
			$soon .= $page
				? sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $lbl ) )
				: '<li><span>' . esc_html( $lbl ) . '</span></li>';
			continue;
		}
		$on++;
		$url   = $page ? get_permalink( $page ) : add_query_arg( 'perioxi', rawurlencode( $name ), get_post_type_archive_link( 'ellada_recipe' ) );
		$img   = ellada_h3b_region_img( $name, $page, $taken );
		$guide = $page && trim( (string) get_post_meta( $page, 'guide_intro', true ) );
		if ( ! $img ) {
			$ini = '';
			foreach ( preg_split( '/\s+/u', $name ) as $w ) {
				if ( 'και' !== $w ) {
					$ini .= mb_substr( $w, 0, 1 );
				}
			}
			$img = '<span class="h3r-ini" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $ini, 0, 2 ), 'UTF-8' ) ) . '</span>';
		}
		$tiles .= sprintf(
			'<li class="h3r-tile%s"><a href="%s">%s<span class="h3r-shade" aria-hidden="true"></span>%s<span class="h3r-foot"><b class="h3r-name">%s</b><span class="h3r-count">%s</span></span></a></li>',
			false === strpos( $img, '<img' ) ? ' is-ph' : '',
			esc_url( $url ),
			$img,
			$guide ? '<span class="h3r-guide">Πλήρης οδηγός</span>' : '',
			esc_html( $lbl ),
			esc_html( sprintf( 1 === $n ? '%d συνταγή' : '%d συνταγές', $n ) )
		);
	}
	$total = count( $names );
	$meter = sprintf(
		'<div class="h3r-meter"><p><b>%d / %d</b> περιφέρειες έχουν ήδη συνταγές</p><span class="h3r-bar" role="presentation"><span style="width:%d%%"></span></span></div>',
		$on,
		$total,
		$total ? round( 100 * $on / $total ) : 0
	);
	$foot = '';
	if ( $soon ) {
		$foot = sprintf(
			'<div class="h3r-soon"><p>Οδηγός έτοιμος, συνταγές σύντομα:</p><ul>%s</ul><a class="h3r-send" href="%s">Στείλτε μια συνταγή του τόπου σας <span aria-hidden="true">→</span></a></div>',
			$soon,
			esc_url( add_query_arg( 'thema', 'syntagi', home_url( '/epikoinonia/' ) ) )
		);
	}
	$credits = function_exists( 'ellada_photo_credits_line' ) ? ellada_photo_credits_line( (array) ( $GLOBALS['ellada_h3b_covers'] ?? array() ), 'h3r-credits' ) : '';
	return '<div class="h3r">' . $meter . '<ul class="h3r-grid">' . $tiles . '</ul>' . $foot . $credits . '</div>';
}

add_filter(
	'do_shortcode_tag',
	function ( $output, $tag ) {
		if ( ! is_front_page() || ! ellada_home_v3b() ) {
			return $output;
		}
		if ( 'ellada_season' === $tag ) {
			return ellada_h3b_season( $output );
		}
		if ( 'ellada_region_index' === $tag ) {
			return ellada_h3b_regions();
		}
		return $output;
	},
	21,
	2
);
