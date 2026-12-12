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

/*
 * 1.63.0 (αξιολόγηση 12/12): canonical στο /syntages/ (χωρίς φίλτρα· με φίλτρα είναι noindex),
 * CollectionPage + ItemList + BreadcrumbList στο /ethima/, ContactPage + BreadcrumbList στην Επικοινωνία.
 */
add_action(
	'wp_head',
	function () {
		if ( is_admin() || ! is_post_type_archive( 'ellada_recipe' ) || ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$url   = get_post_type_archive_link( 'ellada_recipe' );
		$paged = (int) get_query_var( 'paged' );
		if ( $paged > 1 ) {
			$url = trailingslashit( $url ) . 'page/' . $paged . '/';
		}
		printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
	},
	4
);

function ellada_schema_print( $graph ) {
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}

function ellada_schema_crumbs( $post ) {
	return array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Αρχική', 'item' => home_url( '/' ) ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ), 'item' => get_permalink( $post ) ),
		),
	);
}

add_action(
	'wp_head',
	function () {
		if ( is_admin() || ! is_page() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post ) {
			return;
		}
		$url = get_permalink( $post );
		if ( 'ethima' === $post->post_name && function_exists( 'ellada_customs_all' ) && function_exists( 'ellada_customs_v2' ) && ellada_customs_v2() ) {
			$items = array();
			foreach ( ellada_customs_all() as $i => $c ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'url'      => ellada_customs_url( $c ),
					'name'     => $c['title'] . ( $c['place'] ? ' (' . $c['place'] . ')' : '' ),
				);
			}
			if ( ! $items ) {
				return;
			}
			ellada_schema_print(
				array(
					array(
						'@type'       => 'CollectionPage',
						'@id'         => $url . '#page',
						'url'         => $url,
						'name'        => 'Ήθη & έθιμα',
						'description' => 'Έθιμα των γιορτών από όλη την Ελλάδα, μαζί με τα πιάτα και τους τόπους τους.',
						'inLanguage'  => 'el',
						'mainEntity'  => array(
							'@type'           => 'ItemList',
							'name'            => 'Ήθη & έθιμα',
							'numberOfItems'   => count( $items ),
							'itemListElement' => $items,
						),
					),
					ellada_schema_crumbs( $post ),
				)
			);
		} elseif ( 'epikoinonia' === $post->post_name ) {
			ellada_schema_print(
				array(
					array(
						'@type'       => 'ContactPage',
						'@id'         => $url . '#page',
						'url'         => $url,
						'name'        => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
						'description' => 'Στείλτε μας μια συνταγή, έναν τόπο ή μια διόρθωση.',
						'inLanguage'  => 'el',
						'about'       => array(
							'@type'        => 'Organization',
							'name'         => 'Ελλάδα στο Πιάτο',
							'url'          => home_url( '/' ),
							'contactPoint' => array(
								'@type'             => 'ContactPoint',
								'contactType'       => 'customer support',
								'email'             => 'info@elladastopiato.gr',
								'availableLanguage' => 'el',
							),
						),
					),
					ellada_schema_crumbs( $post ),
				)
			);
		}
	},
	20
);
