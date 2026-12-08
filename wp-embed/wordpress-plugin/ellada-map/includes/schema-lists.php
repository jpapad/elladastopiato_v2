<?php
/**
 * 1.49.3: ItemList (JSON-LD) για τις λίστες συνταγών — /syntages/ (χωρίς φίλτρα) και κάθε συλλογή —
 * ώστε η Google να βλέπει ποιες συνταγές περιέχει η σελίδα. + κρυφό H2 πάνω από τις κάρτες της συλλογής
 * (σωστή σειρά επικεφαλίδων: H1 → H2 → H3 κάρτας).
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	function () {
		if ( is_admin() || is_paged() ) {
			return;
		}
		$name = '';
		$ids  = array();
		if ( is_post_type_archive( 'ellada_recipe' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! empty( $_GET['perioxi'] ) || ! empty( $_GET['diatrofi'] ) || ! empty( $_GET['xronos'] ) ) {
				return;
			}
			$name = 'Συνταγές';
			$ids  = wp_list_pluck( ( new WP_Query( ellada_recipe_query_args( 'latest', 0, 60 ) ) )->posts, 'ID' );
		} elseif ( is_singular( 'ellada_collection' ) ) {
			$name = get_the_title();
			$ids  = wp_list_pluck( ( new WP_Query( ellada_recipe_query_args( 'collection', get_queried_object_id(), 60 ) ) )->posts, 'ID' );
		}
		if ( ! $ids ) {
			return;
		}
		$items = array();
		foreach ( array_values( $ids ) as $i => $id ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'url'      => get_permalink( $id ),
				'name'     => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			);
		}
		$data = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'ItemList',
			'name'            => html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ),
			'numberOfItems'   => count( $items ),
			'itemListElement' => $items,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	},
	30
);

add_filter(
	'do_shortcode_tag',
	function ( $output, $tag ) {
		static $done = false;
		if ( $done || 'ellada_cards' !== $tag || ! is_singular( 'ellada_collection' ) || '' === trim( $output ) ) {
			return $output;
		}
		$done = true;
		return '<h2 class="screen-reader-text">Οι συνταγές της συλλογής</h2>' . $output;
	},
	30,
	2
);
