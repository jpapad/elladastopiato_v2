<?php
/**
 * Σελίδες τόπων ΜΕ πλήρη οδηγό (`guide_intro`) στη μορφή v5 (1.59.0) — πίσω από τη λειτουργία «full_v5»
 * (προβολή ?ellada_demo=full5). Χρησιμοποιεί τις σελίδες της region-v5 / area-v5 και αντί για το κουτί
 * «Ο οδηγός γράφεται» βάζει το κείμενο του οδηγού:
 *   - «Ο οδηγός μας» (guide_intro) + «Γιατί να πάτε» (why_go) + καλύτερη εποχή,
 *   - «Τα πιάτα του τόπου» (dishes, με link όπου υπάρχει συνταγή) + «Τοπικά προϊόντα» (local_products),
 *   - «Πότε & πώς»: γαστρονομικό ημερολόγιο (food_calendar), πώς θα έρθετε, συμβουλές (travel_tips).
 * Επαναφορά = κλείσιμο του flag.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

/** Είναι ανοιχτή η v5 για σελίδα με πλήρη οδηγό; */
function ellada_f5_on( $id = 0 ) {
	static $cache = array();
	$id = $id ? (int) $id : (int) get_queried_object_id();
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}
	$on = false;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$demo = ! is_admin() && isset( $_GET['ellada_demo'] ) && 'full5' === $_GET['ellada_demo'];
	if ( $id && ( $demo || ( function_exists( 'ellada_feature' ) && ellada_feature( 'full_v5' ) ) )
		&& 'ellada_location' === get_post_type( $id ) && function_exists( 'ellada_guide_ctx' ) && function_exists( 'ellada_a5_mode' )
		&& ellada_guide_has_text( $id ) && 'place' !== ellada_a5_mode( $id ) ) {
		$c  = ellada_guide_ctx( $id );
		$on = in_array( $c['level'], array( 'region', 'prefecture', 'municipality' ), true ) && $c['region'];
	}
	$cache[ $id ] = $on;
	return $on;
}

/** Η εποχή του μήνα (για το «τώρα» στο ημερολόγιο). */
function ellada_f5_season_now() {
	$m = (int) wp_date( 'n' );
	return in_array( $m, array( 12, 1, 2 ), true ) ? 'winter' : ( $m <= 5 ? 'spring' : ( $m <= 8 ? 'summer' : 'autumn' ) );
}

function ellada_f5_season_key( $label ) {
	$l = mb_strtolower( $label );
	foreach ( array( 'χειμ' => 'winter', 'νοιξ' => 'spring', 'καλοκ' => 'summer', 'φθιν' => 'autumn' ) as $k => $v ) {
		if ( false !== mb_strpos( $l, $k ) ) {
			return $v;
		}
	}
	return '';
}

/** Οι ενότητες του οδηγού. */
function ellada_f5_sections( $id, $c ) {
	$val     = function ( $k ) use ( $id ) {
		return function_exists( 'ellada_guide_val' ) ? ellada_guide_val( $id, $k ) : get_post_meta( $id, $k, true );
	};
	$title   = get_the_title( $id );
	$contact = get_page_by_path( 'epikoinonia', OBJECT, 'page' );
	$curl    = $contact && 'publish' === $contact->post_status ? get_permalink( $contact ) : '';
	$nav     = array( 'odigos' => 'Ο οδηγός' );
	$html    = '';

	/* Ο οδηγός μας + Γιατί να πάτε */
	$paras = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n\s*\r?\n/', (string) $val( 'guide_intro' ) ) ) ) );
	if ( $paras ) { // η πρώτη πρόταση είναι ήδη στο hero
		$first = function_exists( 'ellada_guide_first_sentence' ) ? ellada_guide_first_sentence( $id ) : '';
		$p0    = preg_replace( '/\s+/u', ' ', $paras[0] );
		if ( $first && 0 === mb_strpos( $p0, $first ) && mb_strlen( $p0 ) > mb_strlen( $first ) + 10 ) {
			$paras[0] = trim( mb_substr( $p0, mb_strlen( $first ) ) );
		}
	}
	$why    = array_values( array_filter( array_map( fn( $l ) => trim( ltrim( trim( $l ), "-•· \t" ) ), preg_split( '/\r?\n/', (string) $val( 'why_go' ) ) ) ) );
	$best   = $val( 'best_time_to_visit' );
	$best   = is_array( $best ) ? ( $best['value'] ?? '' ) : (string) $best;
	$bestl  = array(
		'all_year' => 'Όλο τον χρόνο',
		'spring'   => 'Άνοιξη · Μάρτιος – Μάιος',
		'summer'   => 'Καλοκαίρι · Ιούνιος – Αύγουστος',
		'autumn'   => 'Φθινόπωρο · Σεπτέμβριος – Νοέμβριος',
		'winter'   => 'Χειμώνας · Δεκέμβριος – Φεβρουάριος',
	)[ $best ] ?? '';
	$html .= '<section class="r5-wrap r5-sec f5-guide" id="odigos"><div class="f5-guide__grid"><div class="f5-story">'
		. '<p class="r5-eyebrow">Ο οδηγός μας</p><h2 class="r5-h">Λίγα λόγια <span>για τον τόπο</span></h2><div class="f5-text">';
	foreach ( $paras as $p ) {
		$html .= '<p>' . esc_html( $p ) . '</p>';
	}
	$html .= '</div>' . ( $curl ? '<p class="f5-fix">Ξέρετε κάτι που λείπει ή βρήκατε κάποιο λάθος; <a href="' . esc_url( add_query_arg( array( 'thema' => 'lathos', 'selida' => $id ), $curl ) ) . '">Πείτε μας</a></p>' : '' ) . '</div>';
	if ( $why || $bestl ) {
		$html .= '<aside class="f5-why" aria-labelledby="f5-why-h"><p class="r5-eyebrow is-gold">Γιατί να πάτε</p><h3 class="f5-why__h" id="f5-why-h">' . esc_html( $why ? sprintf( 1 === count( $why ) ? 'Ένας λόγος' : '%d λόγοι', count( $why ) ) : 'Πότε να πάτε' ) . '</h3>';
		if ( $why ) {
			$html .= '<ol class="f5-why__list">';
			foreach ( $why as $w ) {
				$html .= '<li>' . esc_html( $w ) . '</li>';
			}
			$html .= '</ol>';
		}
		$html .= ( $bestl ? '<p class="f5-best"><span>Καλύτερη εποχή</span>' . esc_html( $bestl ) . '</p>' : '' ) . '</aside>';
	}
	$html .= '</div></section>';

	/* Τα πιάτα του τόπου + Τοπικά προϊόντα */
	$dishes   = function_exists( 'ellada_guide_pairs' ) ? ellada_guide_pairs( $val( 'dishes' ) ) : array();
	$products = function_exists( 'ellada_guide_pairs' ) ? ellada_guide_pairs( $val( 'local_products' ) ) : array();
	if ( $dishes || $products ) {
		$nav['piata'] = 'Πιάτα';
		$nrec         = 0;
		$li           = '';
		foreach ( $dishes as $i => list( $name, $desc ) ) {
			$rid   = function_exists( 'ellada_guide_dish_recipe' ) ? ellada_guide_dish_recipe( $name ) : 0;
			$nrec += $rid ? 1 : 0;
			$in    = '<span class="f5-dish__i" aria-hidden="true">' . sprintf( '%02d', $i + 1 ) . '</span><strong class="f5-dish__n">' . esc_html( $name ) . '</strong>'
				. ( $desc ? '<span class="f5-dish__d">' . esc_html( $desc ) . '</span>' : '' ) . ( $rid ? '<em class="f5-dish__r">Η συνταγή <span aria-hidden="true">→</span></em>' : '' );
			$li   .= '<li class="f5-dish' . ( $rid ? ' has-recipe' : '' ) . '">' . ( $rid ? '<a href="' . esc_url( get_permalink( $rid ) ) . '">' . $in . '</a>' : '<div>' . $in . '</div>' ) . '</li>';
		}
		$html .= '<section class="r5-wrap r5-sec" id="piata"><div class="r5-head"><div><p class="r5-eyebrow">Στο τραπέζι</p><h2 class="r5-h">Τα πιάτα <span>του τόπου</span></h2></div>'
			. ( $dishes ? '<span class="r5-head__note">' . esc_html( sprintf( '%d πιάτα', count( $dishes ) ) . ( $nrec ? sprintf( ' · %d με συνταγή στο site', $nrec ) : '' ) ) . '</span>' : '' ) . '</div>'
			. ( $li ? '<ul class="f5-dishes">' . $li . '</ul>' : '' );
		if ( $products ) {
			$html .= '<div class="f5-prods"><h3 class="f5-h3">Τοπικά προϊόντα <span>— να τα πάρετε μαζί σας</span></h3><ul>';
			foreach ( $products as list( $name, $note ) ) {
				$html .= '<li><strong>' . esc_html( $name ) . '</strong>' . ( $note ? '<span>' . esc_html( $note ) . '</span>' : '' ) . '</li>';
			}
			$html .= '</ul></div>';
		}
		$html .= '</section>';
	}

	/* Πότε & πώς */
	$cal  = function_exists( 'ellada_guide_pairs' ) ? ellada_guide_pairs( $val( 'food_calendar' ) ) : array();
	$how  = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n\s*\r?\n/', trim( (string) $val( 'how_to_get_there' ) ) ) ) ) );
	$tips = array_values( array_filter( array_map( fn( $l ) => trim( ltrim( trim( $l ), "-•· \t" ) ), preg_split( '/\r?\n/', (string) $val( 'travel_tips' ) ) ) ) );
	if ( $cal || $how || $tips ) {
		$nav['pote'] = 'Πότε & πώς';
		$now         = ellada_f5_season_now();
		$html       .= '<section class="r5-sec is-sand f5-when" id="pote"><div class="r5-wrap"><p class="r5-eyebrow">Πότε &amp; πώς</p><h2 class="r5-h">Ο χρόνος <span>στο τραπέζι</span></h2>';
		if ( $cal ) {
			$html .= '<ol class="f5-cal">';
			foreach ( $cal as list( $when, $what ) ) {
				$k     = ellada_f5_season_key( $when );
				$html .= '<li class="f5-cal__i' . ( $k ? ' is-' . $k : '' ) . ( $k && $k === $now ? ' is-now' : '' ) . '"><span class="f5-cal__s">' . esc_html( $when )
					. ( $k && $k === $now ? ' <span class="f5-cal__now">Τώρα</span>' : '' ) . '</span><span class="f5-cal__w">' . esc_html( $what ) . '</span></li>';
			}
			$html .= '</ol>';
		}
		if ( $how || $tips ) {
			$html .= '<div class="f5-how">';
			if ( $how ) {
				$html .= '<div class="f5-how__c"><h3 class="f5-h3">Πώς θα έρθετε</h3>';
				foreach ( $how as $p ) {
					$html .= '<p>' . esc_html( $p ) . '</p>';
				}
				$html .= '</div>';
			}
			if ( $tips ) {
				$html .= '<div class="f5-how__c"><h3 class="f5-h3">Συμβουλές από εμάς</h3><ul class="f5-tips">';
				foreach ( $tips as $t ) {
					$html .= '<li>' . esc_html( $t ) . '</li>';
				}
				$html .= '</ul></div>';
			}
			$html .= '</div>';
		}
		$html .= '</div></section>';
	}

	/* Πλοήγηση στη σελίδα */
	$more = array( 'region' => array( 'nomoi', 'Νομοί' ), 'prefecture' => array( 'dimoi', 'Δήμοι' ), 'municipality' => array( 'topoi', 'Τόποι' ) )[ $c['level'] ] ?? null;
	if ( $more ) {
		$nav[ $more[0] ] = $more[1];
	}
	$nav['fagito'] = 'Συνταγές';
	$n             = '<nav class="r5-wrap f5-nav" aria-label="Σε αυτή τη σελίδα"><ul>';
	foreach ( $nav as $a => $l ) {
		$n .= '<li><a href="#' . esc_attr( $a ) . '">' . esc_html( $l ) . '</a></li>';
	}
	return $n . '</ul></nav>' . $html;
}

/** Η σελίδα: η v5 του επιπέδου, με τον οδηγό στη θέση της «προόδου». */
function ellada_f5_html( $id ) {
	$c = ellada_guide_ctx( $id );
	if ( 'region' === $c['level'] ) {
		$html = ellada_r5_html( $id );
	} elseif ( 'prefecture' === $c['level'] ) {
		$html = ellada_a5_prefecture_html( $id, $c );
	} else {
		$html = ellada_a5_municipality_html( $id, $c );
	}
	$first = function_exists( 'ellada_guide_first_sentence' ) ? ellada_guide_first_sentence( $id ) : '';
	if ( $first ) {
		$html = preg_replace( '#<p class="r5-lead">.*?</p>#su', '<p class="r5-lead">' . esc_html( $first ) . '</p>', $html, 1 );
	}
	$html = preg_replace( '#<p class="r5-eyebrow is-gold">#', '<p class="r5-eyebrow is-gold"><span class="f5-badge">Πλήρης οδηγός</span>', $html, 1 );
	// Πρώτο κουμπί: «Ο οδηγός»· τα υπόλοιπα σε περίγραμμα.
	$html = preg_replace_callback(
		'#<p class="r5-btns">(.*?)</p>#su',
		fn( $m ) => '<p class="r5-btns"><a class="r5-btn is-gold" href="#odigos">Ο οδηγός <span aria-hidden="true">↓</span></a>' . str_replace( 'r5-btn is-gold', 'r5-btn is-line', $m[1] ) . '</p>',
		$html,
		1
	);
	$sec  = ellada_f5_sections( $id, $c );
	$out  = preg_replace( '#<section class="r5-wrap r5-sec r5-prog-sec">.*?</section>#su', str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $sec ), $html, 1, $done );
	return $done ? $out : $html;
}

add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( false !== $out || ! in_array( $tag, array( 'ellada_guide_hero', 'ellada_guide_crumbs', 'ellada_location_guide', 'ellada_guide', 'ellada_cards', 'ellada_area_map' ), true ) ) {
			return $out;
		}
		$id = function_exists( 'ellada_ctx_id' ) ? ellada_ctx_id( (array) $attr ) : get_the_ID();
		if ( ! ellada_f5_on( $id ) ) {
			return $out;
		}
		if ( 'ellada_cards' === $tag && 'area' !== ( $attr['source'] ?? '' ) ) {
			return $out;
		}
		return 'ellada_guide_hero' === $tag ? ellada_f5_html( $id ) : '';
	},
	7,
	3
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_singular( 'ellada_location' ) && ellada_f5_on() ) {
			$classes[] = 'ellada-r5';
			$classes[] = 'ellada-f5';
		}
		return $classes;
	}
);

/* ═════════════ 1.60.0: κοινά για όλες τις σελίδες τόπων v5 (r5 / a5 / f5) ═════════════ */

/** Είναι η σελίδα τόπου σε μορφή v5; */
function ellada_v5_page( $id = 0 ) {
	$id = $id ? (int) $id : (int) get_queried_object_id();
	if ( ! $id || 'ellada_location' !== get_post_type( $id ) ) {
		return false;
	}
	return ellada_f5_on( $id ) || ( function_exists( 'ellada_r5_on' ) && ellada_r5_on( $id ) ) || ( function_exists( 'ellada_a5_mode' ) && '' !== ellada_a5_mode( $id ) );
}

/* Ένα H1: ο (κρυμμένος) τίτλος του template γίνεται απλή παράγραφος — το H1 είναι στο hero της v5. */
add_filter(
	'elementor/frontend/the_content',
	function ( $content ) {
		if ( ! is_singular( 'ellada_location' ) || false === strpos( $content, 's-loc-title' ) || ! ellada_v5_page() ) {
			return $content;
		}
		return preg_replace( '#<h1\b([^>]*\bs-loc-title\b[^>]*)>(.*?)</h1>#s', '<p$1 hidden>$2</p>', $content );
	},
	99
);

/* Προφόρτωση της φωτογραφίας του hero (πλήρης οδηγός, νομοί/δήμοι με φωτογραφία). Οι περιφέρειες χωρίς κείμενο έχουν δική τους. */
add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'ellada_location' ) ) {
			return;
		}
		$id = get_queried_object_id();
		if ( function_exists( 'ellada_r5_on' ) && ellada_r5_on( $id ) ) {
			return;
		}
		if ( ! ellada_f5_on( $id ) && ! ( function_exists( 'ellada_a5_mode' ) && in_array( ellada_a5_mode( $id ), array( 'prefecture', 'municipality' ), true ) ) ) {
			return;
		}
		$cover = (int) get_post_meta( $id, 'cover_image', true );
		$src   = $cover ? wp_get_attachment_image_src( $cover, 'full' ) : false;
		if ( $src ) {
			$set = wp_get_attachment_image_srcset( $cover, 'full' );
			printf( '<link rel="preload" as="image" href="%s"%s fetchpriority="high">' . "\n", esc_url( $src[0] ), $set ? ' imagesrcset="' . esc_attr( $set ) . '" imagesizes="100vw"' : '' );
		}
	},
	2
);
