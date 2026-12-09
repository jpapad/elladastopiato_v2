<?php
/**
 * Αρχική v4 «τακτοποίηση» (1.52.0), πίσω από τη λειτουργία «home_v4» (προβολή ?ellada_demo=home4).
 * Από την αξιολόγηση αρχικής 9/12:
 *  1. Χωρίς επαναλήψεις: το κολάζ του Αφιερώματος και το «Κάθε τόπος, ένα πιάτο» προτιμούν συνταγές
 *     που δεν φαίνονται ήδη πιο πάνω (συνταγή εβδομάδας, Εποχή, Πρόσφατες).
 *  2. Preload της φωτογραφίας του hero (πριν την έβρισκε ο browser στα ~2,3").
 *  3. Χωρίς το πορτοκαλί «Έχετε μια συνταγή;» (h6-submit) — το ίδιο CTA είναι στις περιφέρειες και στο footer.
 *  4. Το «Ταξίδι με το πιρούνι» (h6-guide) μπαίνει ως λωρίδα στο τέλος των «13 περιφερειών».
 *  5. Κινητό: «Στον πάγκο» κλειστό (ανοίγει με πάτημα), χωρίς τα υλικά στη συνταγή της εβδομάδας.
 * Επαναφορά = κλείσιμο του flag.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

function ellada_home_v4() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! is_admin() && isset( $_GET['ellada_demo'] ) && 'home4' === $_GET['ellada_demo'] ) {
		return true;
	}
	return function_exists( 'ellada_feature' ) && ellada_feature( 'home_v4' );
}

function ellada_home_v4_on() {
	return ! is_admin() && is_front_page() && ellada_home_v4();
}

/** Συνταγές που φαίνονται ήδη στην αρχική πριν από το Αφιέρωμα / το κλείσιμο. */
function ellada_home_shown_ids() {
	$ids = array();
	if ( function_exists( 'ellada_featured_recipe_id' ) && ellada_featured_recipe_id() ) {
		$ids[] = (int) ellada_featured_recipe_id();
	}
	foreach ( array( 'ellada_h3b_season_ids', 'ellada_h3_latest_ids' ) as $k ) {
		$ids = array_merge( $ids, array_map( 'intval', (array) ( $GLOBALS[ $k ] ?? array() ) ) );
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/* ── 2. Preload hero ── */
add_action(
	'wp_head',
	function () {
		if ( ! ellada_home_v4_on() ) {
			return;
		}
		$base = content_url( '/uploads/ellada-brand/' );
		printf( '<link rel="preload" as="image" href="%s" media="(min-width: 768px)" fetchpriority="high">' . "\n", esc_url( $base . 'ellada-hero-dakos-1600.webp' ) );
		printf( '<link rel="preload" as="image" href="%s" media="(max-width: 767px)" fetchpriority="high">' . "\n", esc_url( $base . 'ellada-hero-dakos-900.webp' ) );
	},
	1
);

add_filter(
	'body_class',
	function ( $c ) {
		if ( ellada_home_v4_on() ) {
			$c[] = 'ellada-h4';
		}
		return $c;
	}
);

/* ── 3 & 4. Χωρίς h6-submit / h6-guide (και χωρίς να «τρώνε» αριθμό ενότητας) ── */
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( ! ellada_home_v4_on() ) {
			return $out;
		}
		if ( 'ellada_home_submit' === $tag || 'ellada_home_guide' === $tag ) {
			return '';
		}
		if ( 'ellada_section_head' === $tag && is_array( $attr ) && false !== mb_strpos( (string) ( $attr['title'] ?? '' ), 'Ταξίδι' ) ) {
			return '';
		}
		return $out;
	},
	10,
	3
);

/** Λωρίδα «Ταξίδι με το πιρούνι» κάτω από τις περιφέρειες. */
function ellada_h4_guide_strip() {
	$hub = get_page_by_path( 'odigos', OBJECT, 'page' );
	if ( ! $hub || 'publish' !== $hub->post_status || ! function_exists( 'ellada_guide_place_counts' ) ) {
		return '';
	}
	$g    = ellada_guide_place_counts();
	$full = array();
	if ( function_exists( 'ellada_guide_written' ) ) {
		foreach ( ellada_guide_written( 'region' ) as $rid ) {
			$full[] = sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $rid ) ), esc_html( get_the_title( $rid ) ) );
		}
	}
	return sprintf(
		'<div class="h4-gstrip"><div class="h4-gstrip__t"><p class="h4-gstrip__eyb">Ταξίδι με το πιρούνι</p><p class="h4-gstrip__n"><b>%d</b> νομοί <span aria-hidden="true">·</span> <b>%d</b> δήμοι έχουν ήδη τη σελίδα τους στον οδηγό, με χάρτη και συνταγές.%s</p></div><a class="h4-gstrip__btn" href="%s">Όλος ο οδηγός <span aria-hidden="true">→</span></a></div>',
		(int) $g['prefecture'],
		(int) $g['municipality'],
		$full ? ' Ολοκληρωμένος οδηγός: ' . implode( ', ', $full ) . '.' : '',
		esc_url( get_permalink( $hub ) )
	);
}

/* ── 4 & 5. Περιφέρειες + Εποχή ── */
add_filter(
	'do_shortcode_tag',
	function ( $output, $tag ) {
		if ( ! ellada_home_v4_on() ) {
			return $output;
		}
		if ( 'ellada_region_index' === $tag ) {
			return $output . ellada_h4_guide_strip();
		}
		if ( 'ellada_season' === $tag && false !== strpos( $output, '<div class="h3s-bench"><div class="h3s-bhead">' ) ) {
			// «Στον πάγκο» → <details>· ανοιχτό σε υπολογιστή/χωρίς JS, κλειστό στο κινητό.
			$output = preg_replace(
				'#<div class="h3s-bench"><div class="h3s-bhead">(.*?)</div>#su',
				'<details class="h3s-bench h4-bench" open><summary class="h3s-bhead">$1<span class="h4-bench__more" aria-hidden="true"></span></summary>',
				$output,
				1
			);
			$output = preg_replace( '#(<details class="h3s-bench h4-bench" open>.*?</ul>.*?</ul>)</div>#su', '$1</details><script>(function(){var d=document.currentScript.previousElementSibling,m=window.matchMedia("(max-width: 767px)");if(!d){return;}if(m.matches){d.open=false;}d.querySelector("summary").addEventListener("click",function(e){if(!m.matches){e.preventDefault();}});})();</script>', $output, 1 );
		}
		return $output;
	},
	22,
	2
);
