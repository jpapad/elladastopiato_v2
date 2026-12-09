<?php
/**
 * Αναφορά δημιουργού για φωτογραφίες τρίτων (1.53.0) — π.χ. Wikimedia Commons με άδεια CC BY / CC BY-SA.
 * Τα στοιχεία είναι στο meta `_ellada_credit` της εικόνας: { artist, lic, lic_url, page, source }.
 * Χρήση: φωτογραφίες εξωφύλλου (`cover_image`) των περιφερειών — αρχική, /odigos/, σελίδα περιφέρειας.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

/** Στοιχεία δημιουργού μιας εικόνας ή null. */
function ellada_photo_credit( $att ) {
	$c = $att ? get_post_meta( (int) $att, '_ellada_credit', true ) : null;
	return ( is_array( $c ) && ! empty( $c['artist'] ) ) ? $c : null;
}

/** «Όνομα / Wikimedia Commons, CC BY-SA 4.0» με συνδέσμους (χωρίς πρόθεμα). */
function ellada_photo_credit_text( $att ) {
	$c = ellada_photo_credit( $att );
	if ( ! $c ) {
		return '';
	}
	$who = ! empty( $c['page'] ) ? sprintf( '<a href="%s" rel="nofollow">%s</a>', esc_url( $c['page'] ), esc_html( $c['artist'] ) ) : esc_html( $c['artist'] );
	$lic = ! empty( $c['lic_url'] ) ? sprintf( '<a href="%s" rel="license nofollow">%s</a>', esc_url( $c['lic_url'] ), esc_html( $c['lic'] ) ) : esc_html( $c['lic'] ?? '' );
	return $who . ' / ' . esc_html( $c['source'] ?? 'Wikimedia Commons' ) . ( $lic ? ', ' . $lic : '' );
}

/**
 * 1.54.0: οι αναφορές δεν μπαίνουν πια μέσα στις σελίδες (αρχική, /odigos/) — μεταφέρθηκαν στη σελίδα
 * «Πηγές φωτογραφιών» (/piges-fotografion/, σύνδεσμος στο footer). Η συνάρτηση μένει για συμβατότητα.
 */
function ellada_photo_credits_line( array $list, $class = '' ) {
	return '';
}

/** Όλες οι εικόνες με στοιχεία δημιουργού (νεότερες πρώτα δεν μας ενδιαφέρει — ταξινόμηση με τίτλο γονέα). */
function ellada_photo_sources_items() {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'meta_key'       => '_ellada_credit', // phpcs:ignore WordPress.DB.SlowDBQuery
			'no_found_rows'  => true,
		)
	);
	$out = array();
	foreach ( $ids as $id ) {
		$c = ellada_photo_credit( $id );
		if ( ! $c ) {
			continue;
		}
		$parent = (int) wp_get_post_parent_id( $id );
		$out[]  = array(
			'id'     => $id,
			'c'      => $c,
			'parent' => $parent && 'publish' === get_post_status( $parent ) ? $parent : 0,
			'label'  => $parent ? get_the_title( $parent ) : get_the_title( $id ),
		);
	}
	usort(
		$out,
		function ( $a, $b ) {
			$n = function ( $t ) {
				return strtr( mb_strtolower( $t ), array( 'ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ώ' => 'ω', 'ϊ' => 'ι', 'ϋ' => 'υ', 'ΐ' => 'ι', 'ΰ' => 'υ' ) );
			};
			return strcmp( $n( $a['label'] ), $n( $b['label'] ) );
		}
	);
	return $out;
}

/** [ellada_photo_sources] — σελίδα «Πηγές φωτογραφιών». */
add_shortcode(
	'ellada_photo_sources',
	function () {
		if ( function_exists( 'ellada_front_style' ) ) {
			ellada_front_style();
		}
		$items = ellada_photo_sources_items();
		$cid   = function_exists( 'ellada_footer_page' ) ? ellada_footer_page( 'epikoinonia' ) : 0;
		$curl  = $cid ? add_query_arg( 'thema', 'lathos', get_permalink( $cid ) ) : home_url( '/' );
		$h     = '<div class="ellada-psrc"><p class="ellada-psrc__intro">Για τις φωτογραφίες των περιοχών χρησιμοποιούμε έργα φωτογράφων από το <a href="https://commons.wikimedia.org/" rel="nofollow">Wikimedia Commons</a>, με ελεύθερες άδειες Creative Commons. Εδώ θα βρείτε για καθεμία τον δημιουργό, την άδεια και το πρωτότυπο αρχείο. Τις φωτογραφίες τις έχουμε περικόψει και προσαρμόσει σε μέγεθος· στο site εμφανίζονται και με χρωματική επικάλυψη. Οι προσαρμοσμένες εκδοχές τους διατίθενται με την ίδια άδεια με το πρωτότυπο.</p>';
		if ( $items ) {
			$h .= '<ul class="ellada-psrc__list">';
			foreach ( $items as $it ) {
				$c     = $it['c'];
				$img   = wp_get_attachment_image( $it['id'], 'medium', false, array( 'class' => 'ellada-psrc__img', 'loading' => 'lazy', 'alt' => '' ) );
				$where = $it['parent'] ? '<a href="' . esc_url( get_permalink( $it['parent'] ) ) . '">' . esc_html( $it['label'] ) . '</a>' : esc_html( $it['label'] );
				$alt   = trim( (string) get_post_meta( $it['id'], '_wp_attachment_image_alt', true ) );
				$h    .= '<li class="ellada-psrc__item">' . $img . '<div class="ellada-psrc__txt"><h2 class="ellada-psrc__h">' . $where . '</h2>'
					. ( $alt ? '<p class="ellada-psrc__alt">' . esc_html( $alt ) . '</p>' : '' )
					. '<p class="ellada-psrc__by">Φωτογραφία: ' . ellada_photo_credit_text( $it['id'] ) . '</p>'
					. ( ! empty( $c['page'] ) ? '<p class="ellada-psrc__orig"><a href="' . esc_url( $c['page'] ) . '" rel="nofollow">Το πρωτότυπο αρχείο ↗</a></p>' : '' )
					. '</div></li>';
			}
			$h .= '</ul>';
		}
		$h .= '<p class="ellada-psrc__note">Είστε δημιουργός κάποιας φωτογραφίας και θέλετε να αλλάξει κάτι στην αναφορά; <a href="' . esc_url( $curl ) . '">Γράψτε μας</a>.</p></div>';
		return $h;
	}
);

/* Περιγραφή για τη σελίδα «Πηγές φωτογραφιών» (1.60.0). */
add_filter(
	'ellada_meta_data',
	function ( $data ) {
		if ( is_page( 'piges-fotografion' ) && empty( $data['description'] ) ) {
			$data['description'] = 'Από πού είναι οι φωτογραφίες τόπων του site: δημιουργός, άδεια χρήσης και σύνδεσμος στο πρωτότυπο αρχείο για κάθε εικόνα.';
		}
		return $data;
	},
	20
);
