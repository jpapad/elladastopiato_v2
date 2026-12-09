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

/** Μία γραμμή με όλες τις αναφορές: «Φωτογραφίες: Ήπειρος — X / Wikimedia Commons, CC BY-SA 4.0 · …». */
function ellada_photo_credits_line( array $list, $class = '' ) {
	$bits = array();
	foreach ( $list as $label => $att ) {
		$t = ellada_photo_credit_text( $att );
		if ( $t ) {
			$bits[] = '<li><strong>' . esc_html( $label ) . '</strong> — ' . $t . '</li>';
		}
	}
	/* 1.53.3: διακριτικό — κλειστό <details>, η λίστα ανοίγει σε κάρτα πάνω από το κουμπάκι. */
	return $bits ? '<details class="ellada-credits ' . esc_attr( $class ) . '"><summary><span aria-hidden="true">ⓘ</span> Φωτογραφίες: Wikimedia Commons</summary><ul>' . implode( '', $bits ) . '</ul></details>' : '';
}
