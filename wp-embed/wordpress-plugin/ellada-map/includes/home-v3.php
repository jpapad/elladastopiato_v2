<?php
/**
 * Αρχική v3 (1.48.0): «Πρόσφατες συνταγές» και «Αφιέρωμα του μήνα», πίσω από τη λειτουργία «home_v3»
 * (προβολή ?ellada_demo=home3). Το Elementor 163 δεν αλλάζει: αλλάζει μόνο η έξοδος των shortcodes
 * [ellada_cards source="latest"] και [ellada_home_collections] στην αρχική.
 *
 *   - Πρόσφατες: μία μεγάλη κάρτα (η νεότερη) + 4 μικρές σε 2×2, περιφέρεια πάνω στη φωτογραφία,
 *     χρόνος (+ αναμονή) · δυσκολία με κουκκίδες, κουμπιά κατηγοριών. Κινητό: οι μικρές σε λωρίδα.
 *   - Συλλογές: η συλλογή του μήνα (θέμα της εποχής, αλλιώς η πιο πρόσφατη) σε μεγάλη πετρόλ κάρτα
 *     με αριθμούς και κολάζ φωτογραφιών· οι υπόλοιπες συλλογές από κάτω σε κάρτες.
 */

defined( 'ABSPATH' ) || exit;

function ellada_home_v3() {
	if ( is_admin() ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['ellada_demo'] ) && 'home3' === $_GET['ellada_demo'] ) {
		return true;
	}
	return function_exists( 'ellada_feature' ) && ellada_feature( 'home_v3' );
}

/** Σύντομο όνομα περιφέρειας για την ετικέτα της κάρτας. */
function ellada_h3_region( $id ) {
	$r     = (string) get_post_meta( $id, '_ellada_region', true );
	$short = array(
		'Ανατολική Μακεδονία και Θράκη' => 'Α. Μακεδονία & Θράκη',
		'Περιφέρεια Ανατολικής Μακεδονίας και Θράκης' => 'Α. Μακεδονία & Θράκη',
	);
	return isset( $short[ $r ] ) ? $short[ $r ] : $r;
}

/** «2 ώρες 45 λ. + 24 ώρες μαρινάρισμα». */
function ellada_h3_time( $id ) {
	$t = ellada_minutes( (int) get_post_meta( $id, 'prep_time', true ) + (int) get_post_meta( $id, 'cook_time', true ) );
	if ( function_exists( 'ellada_rest' ) && function_exists( 'ellada_rest_fmt' ) ) {
		$r = ellada_rest( $id );
		if ( $r ) {
			$w   = 'αναμονή';
			$map = array( 'μαρινάρ' => 'μαρινάρισμα', 'μούλιασ' => 'μούλιασμα', 'φούσκ' => 'φούσκωμα', 'στράγγ' => 'στράγγισμα' );
			foreach ( $map as $k => $v ) {
				if ( 0 === mb_strpos( (string) $r['label'], $k ) ) {
					$w = $v;
				}
			}
			$t .= ' + ' . ellada_rest_fmt( $r['min'] ) . ' ' . $w;
		}
	}
	return $t;
}

function ellada_h3_diff( $id ) {
	$diffs = array( 'easy' => 'Εύκολη', 'medium' => 'Μέτρια', 'hard' => 'Απαιτητική' );
	$d     = ellada_select_value( get_post_meta( $id, 'difficulty', true ) );
	if ( ! isset( $diffs[ $d ] ) ) {
		return '';
	}
	$n    = array( 'easy' => 1, 'medium' => 2, 'hard' => 3 );
	$dots = '';
	for ( $i = 1; $i <= 3; $i++ ) {
		$dots .= '<i' . ( $i <= $n[ $d ] ? ' class="is-on"' : '' ) . '></i>';
	}
	return esc_html( $diffs[ $d ] ) . ' <span class="h3x-dots" aria-hidden="true">' . $dots . '</span>';
}

function ellada_h3_meta( $id ) {
	return implode( ' · ', array_filter( array( esc_html( ellada_h3_time( $id ) ), ellada_h3_diff( $id ) ) ) );
}

function ellada_h3_card( $id, $big = false ) {
	$cats = get_the_terms( $id, 'recipe_category' );
	$cat  = is_array( $cats ) && $cats ? $cats[0]->name : '';
	$reg  = ellada_h3_region( $id );
	$img  = get_the_post_thumbnail(
		$id,
		$big ? 'large' : 'medium_large',
		array(
			'class'   => 'h3x-img',
			'loading' => 'lazy',
			'sizes'   => $big ? '(max-width: 860px) 100vw, 560px' : '(max-width: 860px) 70vw, 380px',
		)
	);
	if ( ! $img ) {
		$img = '<span class="ellada-card__placeholder" aria-hidden="true"><span class="ellada-card__ph-mark"></span></span>';
	}
	$new  = ( (int) current_time( 'timestamp' ) - (int) get_post_time( 'U', false, $id ) ) < 21 * DAY_IN_SECONDS; // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
	$tags = ( $big && $new ? '<span class="h3x-new">Νέα</span>' : '' ) . ( $reg ? '<span class="h3x-reg">' . esc_html( $reg ) . '</span>' : '' );
	$url  = esc_url( get_permalink( $id ) );
	if ( $big ) {
		$desc = trim( (string) get_post_meta( $id, 'short_description', true ) );
		return sprintf(
			'<article class="h3x-big"><a href="%1$s">%2$s<span class="h3x-shade" aria-hidden="true"></span><span class="h3x-tags">%3$s</span><span class="h3x-bigbody">%4$s<h3 class="h3x-bigtitle">%5$s</h3>%6$s<span class="h3x-meta">%7$s</span></span></a></article>',
			$url,
			$img,
			$tags,
			$cat ? '<span class="h3x-eyebrow">' . esc_html( $cat ) . '</span>' : '',
			esc_html( get_the_title( $id ) ),
			$desc ? '<span class="h3x-desc">' . esc_html( $desc ) . '</span>' : '',
			ellada_h3_meta( $id )
		);
	}
	return sprintf(
		'<article class="h3x-card"><a href="%1$s"><span class="h3x-media">%2$s<span class="h3x-tags">%3$s</span></span>%4$s<h3 class="h3x-title">%5$s</h3><span class="h3x-meta">%6$s</span></a></article>',
		$url,
		$img,
		$tags,
		$cat ? '<span class="h3x-eyebrow">' . esc_html( $cat ) . '</span>' : '',
		esc_html( get_the_title( $id ) ),
		ellada_h3_meta( $id )
	);
}

/** Κουμπιά κατηγοριών (οι 3 με τις περισσότερες συνταγές). */
function ellada_h3_chips() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'recipe_category',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 3,
		)
	);
	$out = '<a class="is-on" href="' . esc_url( get_post_type_archive_link( 'ellada_recipe' ) ) . '">Όλες</a>';
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$out .= '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
		}
	}
	return '<nav class="h3x-chips" aria-label="Κατηγορίες συνταγών">' . $out . '</nav>';
}

add_filter(
	'do_shortcode_tag',
	function ( $output, $tag, $attr ) {
		if ( ! is_front_page() || ! ellada_home_v3() ) {
			return $output;
		}
		$attr = (array) $attr;
		if ( 'ellada_section_head' === $tag && false !== strpos( $output, 'Νέα στον οδηγό' ) ) {
			return str_replace( 'Νέα στον οδηγό', 'Νέα στο πιάτο', $output );
		}
		if ( 'ellada_cards' === $tag && 'latest' === ( $attr['source'] ?? 'latest' ) && 'recipe' === ( $attr['type'] ?? 'recipe' ) ) {
			$qa = ellada_recipe_query_args( 'latest', 0, 5 );
			if ( 'featured' === ( $attr['exclude'] ?? '' ) && function_exists( 'ellada_featured_recipe_id' ) && ellada_featured_recipe_id() ) {
				$qa['post__not_in'] = array( ellada_featured_recipe_id() );
			}
			$ids = wp_list_pluck( ( new WP_Query( $qa ) )->posts, 'ID' );
			if ( count( $ids ) < 3 ) {
				return $output;
			}
			ellada_front_style();
			$GLOBALS['ellada_h3_latest_ids'] = $ids;
			$first = array_shift( $ids );
			$small = implode( '', array_map( 'ellada_h3_card', $ids ) );
			return ellada_h3_chips() . '<div class="h3x-latest' . ( count( $ids ) < 4 ? ' is-few' : '' ) . '">' . ellada_h3_card( $first, true ) . '<div class="h3x-small">' . $small . '</div></div>';
		}
		if ( 'ellada_home_collections' === $tag ) {
			return '' === trim( $output ) ? $output : ellada_h3_collections( $output );
		}
		return $output;
	},
	20,
	3
);

/** Η συλλογή του μήνα: θέμα της εποχής, αλλιώς «Προβολή στην αρχική», αλλιώς η πιο πρόσφατη. */
function ellada_h3_feature_collection() {
	$ids = get_posts(
		array(
			'post_type'      => 'ellada_collection',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'fields'         => 'ids',
		)
	);
	if ( ! $ids ) {
		return array( 0, array() );
	}
	$m      = (int) current_time( 'n' );
	$season = array( 12 => 'christmas', 1 => 'christmas', 11 => 'autumn' );
	$want   = $season[ $m ] ?? '';
	$pick   = 0;
	foreach ( $ids as $id ) {
		if ( $want && ellada_select_value( get_post_meta( $id, 'theme', true ) ) === $want ) {
			$pick = $id;
			break;
		}
	}
	if ( ! $pick ) {
		foreach ( $ids as $id ) {
			if ( get_post_meta( $id, 'featured', true ) ) {
				$pick = $id;
				break;
			}
		}
	}
	$pick = $pick ? $pick : $ids[0];
	return array( $pick, array_values( array_diff( $ids, array( $pick ) ) ) );
}

function ellada_h3_collections( $orig ) {
	list( $cid, $others ) = ellada_h3_feature_collection();
	if ( ! $cid ) {
		return '';
	}
	$rids = wp_list_pluck( ( new WP_Query( ellada_recipe_query_args( 'collection', $cid, 60 ) ) )->posts, 'ID' );
	if ( ! $rids ) {
		return '';
	}
	ellada_front_style();
	$regions = array();
	$sweets  = 0;
	$photos  = array();
	foreach ( $rids as $r ) {
		$reg = (string) get_post_meta( $r, '_ellada_region', true );
		if ( $reg ) {
			$regions[ $reg ] = 1;
		}
		if ( has_term( 'glyka', 'recipe_category', $r ) ) {
			$sweets++;
		}
		if ( has_post_thumbnail( $r ) ) {
			$photos[] = $r;
		}
	}
	$months = array( 1 => 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου' );
	$url    = esc_url( get_permalink( $cid ) );
	$desc   = trim( (string) get_post_meta( $cid, 'short_description', true ) );

	$stats = '<div><b>' . count( $rids ) . '</b><span>' . ( 1 === count( $rids ) ? 'συνταγή' : 'συνταγές' ) . '</span></div>';
	if ( count( $regions ) > 1 ) {
		$stats .= '<div><b>' . count( $regions ) . '</b><span>περιφέρειες</span></div>';
	}
	if ( $sweets ) {
		$stats .= '<div><b>' . $sweets . '</b><span>' . ( 1 === $sweets ? 'γλυκό' : 'γλυκά' ) . '</span></div>';
	}

	// Κολάζ: 1 μεγάλη + 3 μικρές + «+N ακόμα».
	// Πρώτα όσες δεν φαίνονται ήδη στις «Πρόσφατες».
	$seen   = function_exists( 'ellada_home_v4_on' ) && ellada_home_v4_on() ? ellada_home_shown_ids() : (array) ( $GLOBALS['ellada_h3_latest_ids'] ?? array() );
	$photos = array_merge( array_diff( $photos, $seen ), array_intersect( $photos, $seen ) );
	$tiles  = '';
	$show   = array_slice( $photos, 0, 4 );
	foreach ( $show as $i => $r ) {
		$tiles .= sprintf(
			'<a class="h3x-tile%s" href="%s" aria-label="%s">%s<span>%s</span></a>',
			0 === $i ? ' is-wide' : '',
			esc_url( get_permalink( $r ) ),
			esc_attr( get_the_title( $r ) ),
			get_the_post_thumbnail( $r, 'medium_large', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 860px) 50vw, 360px' ) ),
			esc_html( get_the_title( $r ) )
		);
	}
	$rest = count( $rids ) - count( $show );
	if ( $rest > 0 ) {
		$bg     = isset( $photos[4] ) ? get_the_post_thumbnail( $photos[4], 'medium', array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
		$tiles .= '<a class="h3x-tile is-more" href="' . $url . '" aria-label="' . esc_attr( sprintf( 'Όλο το αφιέρωμα: %d ακόμα συνταγές', $rest ) ) . '">' . $bg . '<b>+' . $rest . ' ακόμα</b></a>';
	}

	// Η κεφαλίδα από την αρχική έξοδο (κρατά τον αριθμό της ενότητας).
	$head = preg_match( '~<header class="ellada-sh.*?</header>~s', $orig, $hm ) ? str_replace( '>Συλλογές<', '>Αφιέρωμα του μήνα<', $hm[0] ) : '';
	$feat = sprintf(
		'<article class="h3x-feat"><div class="h3x-feat__body"><p class="h3x-feat__eyebrow">Αφιέρωμα %1$s</p><h3 class="h3x-feat__title"><a href="%2$s">%3$s</a></h3>%4$s<div class="h3x-feat__stats">%5$s</div><a class="h3x-feat__btn" href="%2$s">Δείτε το αφιέρωμα <span aria-hidden="true">→</span></a></div><div class="h3x-feat__tiles">%6$s</div></article>',
		esc_html( $months[ (int) current_time( 'n' ) ] ),
		$url,
		esc_html( get_the_title( $cid ) ),
		$desc ? '<p class="h3x-feat__desc">' . esc_html( $desc ) . '</p>' : '',
		$stats,
		$tiles
	);
	$more = '';
	if ( $others ) {
		$more = '<div class="ellada-cards h3x-others">' . implode( '', array_map( 'ellada_collection_card', array_slice( $others, 0, 3 ) ) ) . '</div>';
	}
	return '<div class="ellada-homecol h3x-col">' . $head . $feat . $more . '</div>';
}
