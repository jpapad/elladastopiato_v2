<?php
/**
 * Συνταγή «tidy» (1.47.6) — από τις κριτικές 8/12, πίσω από τη λειτουργία «recipe_tidy» (προβολή ?ellada_demo=tidy).
 *
 *   - Τίτλοι ενοτήτων υλικών και όταν ο τίτλος είναι στην ίδια γραμμή με το πρώτο υλικό (blocks.php).
 *   - Σειρά: … Ιστορία · Τόπος → στο τέλος «Πηγές» (εικονίδιο βιβλίου) + «Βρήκατε κάποιο λάθος;» σε μία λωρίδα.
 *   - Κείμενο που διαβάζεται σωστά και χωρίς CSS (Google, αναγνώστες, εργαλεία): χωρίς διπλό αρχικό γράμμα,
 *     κενά ανάμεσα σε ποσότητα/υλικό και τίτλο/κείμενο παραλλαγής, Μυστικά χωρίς διπλή αρίθμηση.
 *   - Παραλλαγές: κόβονται στην άνω τελεία («Χωρίς φυτίνη» / «βάλτε βούτυρο ή μόνο ελαιόλαδο»).
 *   - Πεδίο «Αναμονή» (μαρινάρισμα, μούλιασμα, ψύξη): στην κάρτα «με μια ματιά» και στον totalTime της Google.
 *   - Δυσκολία με 3 κουκκίδες.
 */

defined( 'ABSPATH' ) || exit;

function ellada_tidy() {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['ellada_demo'] ) && 'tidy' === $_GET['ellada_demo'] ) {
		return true;
	}
	return function_exists( 'ellada_feature' ) && ellada_feature( 'recipe_tidy' );
}

add_filter(
	'body_class',
	function ( $c ) {
		if ( is_singular( 'ellada_recipe' ) && ellada_tidy() ) {
			$c[] = 'ellada-tidy';
		}
		return $c;
	}
);

/* ═════════════════════ Πεδίο «Αναμονή» ═════════════════════ */

add_action(
	'acf/init',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		acf_add_local_field_group(
			array(
				'key'      => 'group_ellada_rest',
				'title'    => 'Αναμονή',
				'fields'   => array(
					array(
						'key'          => 'field_ellada_rest_time',
						'label'        => 'Χρόνος αναμονής',
						'name'         => 'rest_time',
						'type'         => 'number',
						'min'          => 0,
						'max'          => 10080,
						'append'       => 'λεπτά',
						'instructions' => 'Μαρινάρισμα, μούλιασμα, ψύξη, φούσκωμα ζύμης… (π.χ. 1440 = 24 ώρες). Δεν μετρά στον χρόνο προετοιμασίας/μαγειρέματος.',
					),
					array(
						'key'          => 'field_ellada_rest_label',
						'label'        => 'Τι είναι η αναμονή',
						'name'         => 'rest_label',
						'type'         => 'text',
						'placeholder'  => 'μαρινάρισμα στο ψυγείο',
						'instructions' => 'Λίγες λέξεις, με μικρά γράμματα.',
					),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ellada_recipe' ) ) ),
				'position' => 'side',
			)
		);
	}
);

function ellada_rest( $id ) {
	$m = (int) get_post_meta( $id, 'rest_time', true );
	if ( $m <= 0 ) {
		return null;
	}
	return array(
		'min'   => $m,
		'label' => trim( (string) get_post_meta( $id, 'rest_label', true ) ),
	);
}

/** «24 ώρες», «8 ώρες», «1 ώρα 30′», «45 λεπτά», «2 μέρες». */
function ellada_rest_fmt( $m ) {
	if ( $m >= 2880 && 0 === $m % 1440 ) {
		return ( $m / 1440 ) . ' μέρες';
	}
	if ( $m >= 60 ) {
		$h = intdiv( $m, 60 );
		$r = $m % 60;
		return $h . ( 1 === $h ? ' ώρα' : ' ώρες' ) . ( $r ? ' ' . $r . '′' : '' );
	}
	return $m . ' λεπτά';
}

add_filter(
	'ellada_recipe_schema',
	function ( $data, $id ) {
		$rest = ellada_rest( $id );
		if ( $rest && ellada_tidy() && function_exists( 'ellada_iso_minutes' ) ) {
			$prep              = (int) get_post_meta( $id, 'prep_time', true );
			$cook              = (int) get_post_meta( $id, 'cook_time', true );
			$data['totalTime'] = ellada_iso_minutes( $prep + $cook + $rest['min'] );
		}
		return $data;
	},
	15,
	2
);

/* ═════════════════════ Δυσκολία με κουκκίδες ═════════════════════ */

function ellada_tidy_dots( $diff ) {
	$n = array( 'easy' => 1, 'medium' => 2, 'hard' => 3 );
	if ( ! isset( $n[ $diff ] ) ) {
		return '';
	}
	$out = '';
	for ( $i = 1; $i <= 3; $i++ ) {
		$out .= '<i' . ( $i <= $n[ $diff ] ? ' class="is-on"' : '' ) . '></i>';
	}
	return '<span class="r6-dots" aria-hidden="true">' . $out . '</span>';
}

/* ═════════════════════ Πηγές + «Βρήκατε λάθος;» στο τέλος ═════════════════════ */

function ellada_tidy_trust_html( $id ) {
	$kinds = function_exists( 'ellada_recipe_kinds' ) ? ellada_recipe_kinds() : array();
	$kind  = (string) get_post_meta( $id, 'recipe_kind', true );
	$by    = trim( (string) get_post_meta( $id, 'verified_by', true ) );
	$when  = function_exists( 'ellada_month_year' ) ? ellada_month_year( get_post_meta( $id, 'verified_on', true ) ) : '';
	$src   = function_exists( 'ellada_trust_sources_html' ) ? ellada_trust_sources_html( $id ) : '';
	$rep   = function_exists( 'ellada_trust_report_url' ) ? ellada_trust_report_url( $id ) : '';
	$book  = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5"/></svg>';
	$body  = '';
	if ( isset( $kinds[ $kind ] ) ) {
		$body .= sprintf( '<p class="ellada-trust__kind"><span class="ellada-kind is-%1$s">%2$s</span> %3$s</p>', esc_attr( $kind ), esc_html( $kinds[ $kind ][0] ), esc_html( $kinds[ $kind ][1] ) );
	}
	if ( $by ) {
		$body .= '<p class="ellada-trust__by"><span aria-hidden="true">✓</span> Ελέγχθηκε από <strong>' . esc_html( $by ) . '</strong>' . ( $when ? ' · ' . esc_html( $when ) : '' ) . '</p>';
	}
	if ( $src ) {
		$note  = apply_filters( 'ellada_sources_note', 'Η συνταγή είναι ξαναγραμμένη από εμάς· έχουμε συμπληρώσει ποσότητες και οδηγίες όπου έλειπαν.', $id );
		$body .= $src . ( $note ? '<p class="ellada-trust__note">' . esc_html( $note ) . '</p>' : '' );
	}
	$report = $rep ? '<p class="ellada-trust__report">Βρήκατε κάποιο λάθος ή τη φτιάχνετε αλλιώς στον τόπο σας; <a href="' . esc_url( $rep ) . '">Πείτε μας</a></p>' : '';
	if ( ! $body && ! $report ) {
		return '';
	}
	$head = $src ? '<h2 class="ellada-trust__title"><span class="ellada-trust__ico">' . $book . '</span>Πηγές</h2>' : ( $body ? '<h2 class="ellada-trust__title"><span class="ellada-trust__ico">' . $book . '</span>Σχετικά με τη συνταγή</h2>' : '' );
	return '<aside class="ellada-trust is-tidy" aria-label="Πηγές και διορθώσεις">' . ( $body ? '<div class="ellada-trust__body">' . $head . $body . '</div>' : '' ) . $report . '</aside>';
}
