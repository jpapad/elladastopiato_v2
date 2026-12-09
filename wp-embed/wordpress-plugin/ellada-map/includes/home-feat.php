<?php
/**
 * «Η συνταγή της εβδομάδας» v2 (1.50.0), πίσω από τη λειτουργία «feat_v2» (προβολή ?ellada_demo=feat2).
 *
 * Αυτόματη αλλαγή: κάθε Δευτέρα (εβδομάδα ISO, ώρα Ελλάδας) διαλέγεται μόνη της μία συνταγή:
 *   + έχει φωτογραφία (100) · + ταιριάζει στη γιορτή των ημερών (ετικέτα περίστασης, 40) ·
 *   + νηστίσιμη σε περίοδο νηστείας (20) · + υλικά της εποχής (15) · + νέα < 30 μέρες (5) ·
 *   − όσες έχουν μπει τις προηγούμενες εβδομάδες (όσο υπάρχουν άλλες) · ισοπαλία: σταθερό «ανακάτεμα» ανά εβδομάδα.
 * Κατάσταση: option `ellada_featured_auto` = { week, id, history: [[week, id], …] }.
 * Χειροκίνητα: το ★ στη συνταγή ισχύει μόνο για την τρέχουσα εβδομάδα (option `ellada_featured_pin` = εβδομάδα).
 * Η αρχική κρατιέται στην cache του LiteSpeed το πολύ ως την επόμενη Δευτέρα 00:00, και ένα καθημερινό
 * cron (`ellada_feat_rotate`) αλλάζει την εβδομάδα και καθαρίζει την cache.
 */

defined( 'ABSPATH' ) || exit;

function ellada_feat_v2() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! is_admin() && isset( $_GET['ellada_demo'] ) && 'feat2' === $_GET['ellada_demo'] ) {
		return true;
	}
	return function_exists( 'ellada_feature' ) && ellada_feature( 'feat_v2' );
}

function ellada_feat_now() {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

function ellada_feat_week( ?DateTimeImmutable $now = null ) {
	return ( $now ? $now : ellada_feat_now() )->format( 'o-\WW' );
}

/** «8–14 Δεκεμβρίου» ή «29 Δεκεμβρίου – 4 Ιανουαρίου». */
function ellada_feat_week_label( ?DateTimeImmutable $now = null ) {
	$now = $now ? $now : ellada_feat_now();
	$mon = $now->setTime( 0, 0 )->modify( '-' . ( (int) $now->format( 'N' ) - 1 ) . ' days' );
	$sun = $mon->modify( '+6 days' );
	$gen = array( 1 => 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου' );
	if ( $mon->format( 'n' ) === $sun->format( 'n' ) ) {
		return $mon->format( 'j' ) . '–' . $sun->format( 'j' ) . ' ' . $gen[ (int) $sun->format( 'n' ) ];
	}
	return $mon->format( 'j' ) . ' ' . $gen[ (int) $mon->format( 'n' ) ] . ' – ' . $sun->format( 'j' ) . ' ' . $gen[ (int) $sun->format( 'n' ) ];
}

/** Οι ετικέτες περίστασης και αν είναι νηστεία, για τη γιορτή αυτών των ημερών. */
function ellada_feat_occ_terms( DateTimeImmutable $now ) {
	$occ = function_exists( 'ellada_season_occasion' ) ? ellada_season_occasion( $now ) : null;
	if ( ! $occ ) {
		return array( array(), false, null );
	}
	$map   = function_exists( 'ellada_collection_theme_occasions' ) ? ellada_collection_theme_occasions() : array();
	$terms = array();
	foreach ( (array) $occ[2] as $theme ) {
		if ( 'fasting' !== $theme && isset( $map[ $theme ] ) ) {
			$terms = array_merge( $terms, $map[ $theme ] );
		}
	}
	if ( in_array( $occ[0], array( 'Σαρακοστή', 'Μεγάλη Εβδομάδα' ), true ) ) {
		$terms[] = 'sarakosti';
	}
	return array( array_values( array_unique( $terms ) ), in_array( 'fasting', (array) $occ[2], true ), $occ );
}

function ellada_feat_valid( $id ) {
	return $id && 'ellada_recipe' === get_post_type( $id ) && 'publish' === get_post_status( $id );
}

/** Διαλέγει τη συνταγή μιας εβδομάδας. */
function ellada_feat_pick( DateTimeImmutable $now, array $history ) {
	$ids = get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	if ( ! $ids ) {
		return 0;
	}
	list( $terms, $fasting ) = ellada_feat_occ_terms( $now );
	$week   = ellada_feat_week( $now );
	$month  = (int) $now->format( 'n' );
	$season = function_exists( 'ellada_season_recipes' ) ? ellada_season_recipes( $month, 300 ) : array();
	// Όσες μπήκαν πρόσφατα δεν ξαναμπαίνουν, όσο υπάρχουν άλλες (κρατάμε έξω το πολύ τις μισές).
	$recent = array_slice( array_map( 'intval', array_column( $history, 1 ) ), 0, max( 0, min( 12, intdiv( count( $ids ), 2 ) ) ) );
	$best   = 0;
	$score  = PHP_INT_MIN;
	foreach ( $ids as $id ) {
		$s = has_post_thumbnail( $id ) ? 100 : 0;
		if ( $terms && has_term( $terms, 'recipe_occasion', $id ) ) {
			$s += 40;
		}
		if ( $fasting && has_term( 'nistisimo', 'recipe_diet', $id ) ) {
			$s += 20;
		}
		if ( in_array( (int) $id, $season, true ) ) {
			$s += 15;
		}
		if ( ( time() - (int) get_post_time( 'U', true, $id ) ) < 30 * DAY_IN_SECONDS ) {
			$s += 5;
		}
		if ( in_array( (int) $id, $recent, true ) ) {
			$s -= 1000;
		}
		$s = $s * 100 + ( crc32( $week . ':' . $id ) % 100 );
		if ( $s > $score ) {
			$score = $s;
			$best  = (int) $id;
		}
	}
	return $best;
}

/** Η κατάσταση της εβδομάδας (αλλάζει μόνη της τη Δευτέρα). */
function ellada_feat_state() {
	static $state = null;
	if ( null !== $state ) {
		return $state;
	}
	$now   = ellada_feat_now();
	$week  = ellada_feat_week( $now );
	$state = get_option( 'ellada_featured_auto' );
	$state = is_array( $state ) ? $state : array();
	$hist  = isset( $state['history'] ) && is_array( $state['history'] ) ? $state['history'] : array();
	if ( ( $state['week'] ?? '' ) === $week && ellada_feat_valid( (int) ( $state['id'] ?? 0 ) ) ) {
		return $state;
	}
	$changed_week = ! empty( $state['week'] ) && $state['week'] !== $week;
	if ( $changed_week && ! empty( $state['id'] ) ) {
		array_unshift( $hist, array( $state['week'], (int) $state['id'] ) );
	}
	// Ό,τι ήταν «συνταγή της εβδομάδας» πριν από την αυτόματη επιλογή μετράει κι αυτό ως πρόσφατο.
	$old = (int) get_option( 'ellada_featured_recipe' );
	if ( ! $hist && $old ) {
		$hist[] = array( 'manual', $old );
	}
	$hist  = array_slice( $hist, 0, 20 );
	$state = array(
		'week'    => $week,
		'id'      => ellada_feat_pick( $now, $hist ),
		'history' => $hist,
	);
	update_option( 'ellada_featured_auto', $state, false );
	if ( $changed_week ) {
		add_action( 'shutdown', fn() => do_action( 'litespeed_purge_all' ) );
	}
	return $state;
}

/** Το ★ χειροκίνητα: μόνο για την εβδομάδα που ορίστηκε. */
function ellada_feat_manual_id() {
	$id = (int) get_option( 'ellada_featured_recipe' );
	return ( get_option( 'ellada_featured_pin' ) === ellada_feat_week() && ellada_feat_valid( $id ) ) ? $id : 0;
}

/** Καλείται από το ellada_featured_recipe_id() (home.php) όταν είναι ανοιχτή η v2. */
function ellada_feat_auto_id() {
	$m = ellada_feat_manual_id();
	return $m ? $m : (int) ellada_feat_state()['id'];
}

/* Στο ★ της συνταγής: η επιλογή «κλειδώνει» για την τρέχουσα εβδομάδα. */
add_action(
	'save_post_ellada_recipe',
	function ( $post_id ) {
		if ( ! isset( $_POST['ellada_featured_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ellada_featured_nonce'] ), 'ellada_featured' ) ) {
			return;
		}
		if ( ! empty( $_POST['ellada_featured_recipe'] ) && current_user_can( 'edit_post', $post_id ) ) {
			update_option( 'ellada_featured_pin', ellada_feat_week(), false );
		}
	},
	20
);
add_action(
	'post_submitbox_misc_actions',
	function ( $post ) {
		if ( 'ellada_recipe' === $post->post_type && ellada_feature( 'feat_v2' ) ) {
			$cur = ellada_feat_auto_id();
			printf(
				'<div class="misc-pub-section" style="color:#646970;font-size:12px;padding-top:0">Αλλάζει μόνη της κάθε Δευτέρα. Αυτή την εβδομάδα: <b>%s</b>. Το ★ ισχύει ως την Κυριακή.</div>',
				esc_html( $cur ? get_the_title( $cur ) : '—' )
			);
		}
	},
	20
);

/* Καθημερινά λίγο μετά τα μεσάνυχτα: αλλάζει η εβδομάδα και καθαρίζει η cache. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'ellada_feat_rotate' ) ) {
			$t = ellada_feat_now()->setTime( 0, 7 )->modify( '+1 day' );
			wp_schedule_event( $t->getTimestamp(), 'daily', 'ellada_feat_rotate' );
		}
	}
);
add_action(
	'ellada_feat_rotate',
	function () {
		if ( ellada_feature( 'feat_v2' ) ) {
			ellada_feat_state();
		}
	}
);

/* Η αρχική μένει στην cache το πολύ ως τη Δευτέρα 00:00. */
add_action(
	'template_redirect',
	function () {
		if ( is_front_page() && ellada_feat_v2() ) {
			$now  = ellada_feat_now();
			$next = $now->setTime( 0, 0 )->modify( '+' . ( 8 - (int) $now->format( 'N' ) ) . ' days' );
			$ttl  = max( 300, $next->getTimestamp() - $now->getTimestamp() + 60 );
			do_action( 'litespeed_control_set_ttl', $ttl );
		}
	}
);

/* ═════════════════════ Η κάρτα ═════════════════════ */

/** «Γιατί αυτή την εβδομάδα» (HTML). */
function ellada_feat_why( $id, DateTimeImmutable $now ) {
	list( $terms, $fasting, $occ ) = ellada_feat_occ_terms( $now );
	$parts = array();
	$fit   = $terms && has_term( $terms, 'recipe_occasion', $id );
	if ( $occ ) {
		$cd = function_exists( 'ellada_h3b_countdown' ) ? ellada_h3b_countdown( $now, $occ[0] ) : null;
		if ( $cd && ( $fit || ( $fasting && has_term( 'nistisimo', 'recipe_diet', $id ) ) ) ) {
			$w       = explode( ' ', $cd[1], 2 );
			$parts[] = sprintf( '%s <strong>%d %s</strong> %s.', 1 === $cd[0] ? 'Μένει' : 'Μένουν', $cd[0], esc_html( $w[0] ), esc_html( $w[1] ?? '' ) );
		} elseif ( $fit ) {
			$say     = array(
				'Γιορτινό τραπέζι'  => 'Είναι οι μέρες του γιορτινού τραπεζιού.',
				'Πάσχα'             => 'Είναι η εβδομάδα του Πάσχα.',
				'Απόκριες'          => 'Είναι Απόκριες.',
				'Σαρακοστή'         => 'Είναι Σαρακοστή.',
				'Μεγάλη Εβδομάδα'   => 'Είναι η Μεγάλη Εβδομάδα.',
				'Σαραντάμερο'       => 'Είναι το Σαραντάμερο, πριν από τα Χριστούγεννα.',
				'Δεκαπενταύγουστος' => 'Είναι οι μέρες του Δεκαπενταύγουστου.',
			);
			$parts[] = esc_html( $say[ $occ[0] ] ?? 'Ταιριάζει στις μέρες: ' . $occ[0] . '.' );
		}
		if ( $fasting && has_term( 'nistisimo', 'recipe_diet', $id ) ) {
			$parts[] = esc_html( 'Νηστίσιμη, για το ' . ( 'Σαραντάμερο' === $occ[0] ? 'Σαραντάμερο' : 'τραπέζι της νηστείας' ) . '.' );
		}
	}
	if ( ! $parts && function_exists( 'ellada_h3b_matches' ) ) {
		$hits = array_map( fn( $n ) => mb_strtolower( $n, 'UTF-8' ), array_slice( ellada_h3b_matches( $id, (int) $now->format( 'n' ) ), 0, 2 ) );
		if ( $hits ) {
			$parts[] = esc_html( 'Είναι η εποχή για ' . implode( ' & ', $hits ) . '.' );
		}
	}
	// Μία πρόταση από την ιστορία της συνταγής.
	$story = trim( wp_strip_all_tags( (string) get_post_meta( $id, 'story', true ) ) );
	if ( $story && preg_match( '/^(.{40,220}?[.!;])(\s|$)/us', $story, $m ) ) {
		$parts[] = esc_html( $m[1] );
	}
	if ( ! $parts ) {
		$reg     = function_exists( 'ellada_recipe_region' ) ? ellada_recipe_region( $id ) : '';
		$parts[] = esc_html( $reg ? 'Ένα πιάτο από ' . ( function_exists( 'ellada_region_from' ) ? preg_replace( '/^από\s+/u', '', ellada_region_from( $reg ) ) : $reg ) . ' για το τραπέζι της εβδομάδας.' : 'Η πρότασή μας για το τραπέζι της εβδομάδας.' );
	}
	return implode( ' ', array_slice( $parts, 0, 2 ) );
}

/** Τα πρώτα υλικά (σύντομα ονόματα) και πόσα είναι όλα. */
function ellada_feat_ings( $id, $max = 6 ) {
	$names = array();
	$total = 0;
	foreach ( array_filter( (array) get_field( 'ingredients', $id ), 'is_array' ) as $row ) {
		$item = trim( wp_strip_all_tags( (string) ( $row['item'] ?? '' ) ) );
		if ( '' === $item ) {
			continue;
		}
		$total++;
		$short = preg_split( '/\s*(?:[,(]|\s(?:για|ή|και|από|με)\s)/u', $item )[0];
		$short = trim( preg_replace( '/\s+/u', ' ', $short ) );
		if ( mb_strlen( $short ) > 24 ) {
			$short = implode( ' ', array_slice( explode( ' ', $short ), 0, 2 ) );
		}
		$short = mb_strtoupper( mb_substr( $short, 0, 1 ) ) . mb_substr( $short, 1 );
		if ( $short && count( $names ) < $max && ! in_array( $short, $names, true ) ) {
			$names[] = $short;
		}
	}
	return array( $names, $total );
}

function ellada_feat_html( $id ) {
	$now   = ellada_feat_now();
	$url   = esc_url( get_permalink( $id ) );
	$title = get_the_title( $id );
	$reg   = function_exists( 'ellada_recipe_region' ) ? ellada_recipe_region( $id ) : '';
	$regs  = function_exists( 'ellada_h3_region' ) ? ellada_h3_region( $id ) : $reg;
	$cats  = get_the_terms( $id, 'recipe_category' );
	$cat   = is_array( $cats ) && $cats ? $cats[0]->name : '';
	$desc  = trim( (string) get_post_meta( $id, 'short_description', true ) );
	$img   = get_the_post_thumbnail( $id, 'large', array( 'class' => 'fx2-img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 860px) 100vw, 680px' ) );

	// Ετικέτα γιορτής (αν η συνταγή ταιριάζει στις μέρες).
	list( $terms ) = ellada_feat_occ_terms( $now );
	$occ_name      = '';
	if ( $terms ) {
		$ot = get_the_terms( $id, 'recipe_occasion' );
		foreach ( is_array( $ot ) ? $ot : array() as $t ) {
			if ( in_array( $t->slug, $terms, true ) ) {
				$occ_name = $t->name;
				break;
			}
		}
	}
	if ( ! $occ_name && has_term( 'nistisimo', 'recipe_diet', $id ) ) {
		$occ_name = 'Νηστίσιμη';
	}

	// Στοιχεία.
	$mins  = (int) get_post_meta( $id, 'prep_time', true ) + (int) get_post_meta( $id, 'cook_time', true );
	$rest  = function_exists( 'ellada_rest' ) ? ellada_rest( $id ) : null;
	$rsub  = '';
	if ( $rest && function_exists( 'ellada_rest_fmt' ) ) {
		$w = 'αναμονή';
		foreach ( array( 'μαρινάρ' => 'μαρινάρισμα', 'μούλιασ' => 'μούλιασμα', 'φούσκ' => 'φούσκωμα', 'στράγγ' => 'στράγγισμα', 'πήξ' => 'πήξιμο' ) as $k => $v ) {
			if ( 0 === mb_strpos( (string) $rest['label'], $k ) ) {
				$w = $v;
			}
		}
		$rsub = '+ ' . ellada_rest_fmt( $rest['min'] ) . ' ' . $w;
	}
	$serv  = (int) get_post_meta( $id, 'servings', true );
	$kcal  = (int) get_post_meta( $id, 'calories', true );
	$diff  = function_exists( 'ellada_h3_diff' ) ? ellada_h3_diff( $id ) : '';
	$facts = array();
	if ( $mins ) {
		$facts[] = array( 'Χρόνος', esc_html( ellada_minutes( $mins ) ), $rsub );
	}
	if ( $serv ) {
		$facts[] = array( 'Μερίδες', (string) $serv, '' );
	}
	if ( $diff ) {
		$facts[] = array( 'Δυσκολία', $diff, '' );
	}
	if ( $kcal ) {
		$facts[] = array( 'Ενέργεια', '≈ ' . $kcal . ' kcal', 'ανά μερίδα' );
	}
	$dl = '';
	foreach ( $facts as $f ) {
		$dl .= '<div><dt>' . esc_html( $f[0] ) . '</dt><dd>' . $f[1] . ( $f[2] ? '<small>' . esc_html( $f[2] ) . '</small>' : '' ) . '</dd></div>';
	}
	$dl = $dl ? '<dl class="fx2-facts">' . $dl . '</dl>' : '';

	$why = ellada_feat_why( $id, $now );
	$why = '<div class="fx2-why"><span class="fx2-why__ic" aria-hidden="true">★</span><p><span class="fx2-why__h">Γιατί αυτή την εβδομάδα</span>' . $why . '</p></div>';

	$eyebrow = implode( ' · ', array_filter( array( $regs, $cat ) ) );
	$head    = ( $eyebrow ? '<p class="fx2-eyebrow">' . esc_html( $eyebrow ) . '</p>' : '' )
		. '<h3 class="fx2-title"><a href="' . $url . '">' . esc_html( $title ) . '</a></h3>'
		. ( $desc ? '<p class="fx2-desc">' . esc_html( $desc ) . '</p>' : '' );

	$fav = sprintf(
		'<button type="button" class="fx2-favbtn" data-fx2-fav="%1$d" aria-pressed="false"><span aria-hidden="true">♡</span> <span data-l>Αποθήκευση</span></button>',
		(int) $id
	);
	$btn = '<a class="fx2-btn" href="' . $url . '">Δείτε τη συνταγή <span aria-hidden="true">→</span></a>';

	$map = $reg && function_exists( 'ellada_mini_map_svg' ) ? ellada_mini_map_svg( $reg, 'fx2-map' ) : '';

	if ( $img ) {
		list( $ings, $total ) = ellada_feat_ings( $id );
		$chips                = '';
		foreach ( $ings as $n ) {
			$chips .= '<li>' . esc_html( $n ) . '</li>';
		}
		if ( $total > count( $ings ) ) {
			$chips .= '<li class="is-more">+' . ( $total - count( $ings ) ) . '</li>';
		}
		$tags = ( $regs ? '<span class="fx2-reg">' . ( $map ? '<span class="fx2-reg__map">' . $map . '</span>' : '' ) . esc_html( $regs ) . '</span>' : '' )
			. ( $occ_name ? '<span class="fx2-occ">' . esc_html( $occ_name ) . '</span>' : '' );
		$card = sprintf(
			'<article class="fx2-card"><div class="fx2-media"><a href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a><span class="fx2-tags">%3$s</span><button type="button" class="fx2-heart" data-fx2-fav="%4$d" aria-pressed="false" aria-label="%5$s"><span aria-hidden="true">♡</span></button></div><div class="fx2-body">%6$s<div class="fx2-head">%7$s</div>%8$s%9$s<div class="fx2-actions">%10$s%11$s</div></div></article>',
			$url,
			$img,
			$tags,
			(int) $id,
			esc_attr( 'Στις αγαπημένες: ' . $title ),
			$why,
			$head,
			$dl,
			$chips ? '<div class="fx2-ings"><p class="fx2-ings__h">Θα χρειαστείτε</p><ul>' . $chips . '</ul></div>' : '',
			$btn,
			$fav
		);
	} else {
		$send = esc_url( add_query_arg( 'thema', 'syntagi', home_url( '/epikoinonia/' ) ) );
		$card = sprintf(
			'<article class="fx2-card is-noimg"><div class="fx2-place">%1$s%2$s</div><div class="fx2-body">%3$s<div class="fx2-head">%4$s</div><p class="fx2-send">Έχετε φωτογραφία από αυτό το πιάτο; <a href="%5$s">Στείλτε τη μας</a></p></div><div class="fx2-side">%6$s<div class="fx2-actions">%7$s%8$s</div></div></article>',
			$map,
			$reg ? '<span class="fx2-place__name">' . esc_html( $regs ) . '</span>' : '',
			$why,
			$head,
			$send,
			$dl,
			$btn,
			$fav
		);
	}

	// Οι προηγούμενες εβδομάδες.
	$prev = '';
	$seen = array( (int) $id );
	foreach ( (array) ( ellada_feat_state()['history'] ?? array() ) as $h ) {
		$pid = (int) ( $h[1] ?? 0 );
		if ( 'manual' === ( $h[0] ?? '' ) || in_array( $pid, $seen, true ) || ! ellada_feat_valid( $pid ) ) {
			continue;
		}
		$seen[] = $pid;
		$prev  .= ( $prev ? '<span aria-hidden="true"> · </span>' : '' ) . '<a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a>';
		if ( count( $seen ) > 3 ) {
			break;
		}
	}
	$top = '<div class="fx2-top"><span class="fx2-week">Εβδομάδα ' . esc_html( ellada_feat_week_label( $now ) ) . '</span>'
		. ( $prev ? '<p class="fx2-prev"><span>Τις προηγούμενες εβδομάδες:</span> ' . $prev . '</p>' : '' ) . '</div>';

	return '<div class="fx2">' . $top . $card . '</div>';
}

add_filter(
	'do_shortcode_tag',
	function ( $out, $tag ) {
		if ( 'ellada_featured' !== $tag || ! ellada_feat_v2() || ! is_front_page() ) {
			return $out;
		}
		$id = ellada_feat_auto_id();
		if ( ! $id ) {
			return $out;
		}
		add_action( 'wp_footer', 'ellada_feat_js', 40 );
		return ellada_feat_html( $id );
	},
	21,
	2
);

function ellada_feat_js() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<script>
	(function () {
		function favs() { try { var f = JSON.parse(localStorage.getItem('ellada-favs') || 'null'); return Array.isArray(f) ? f : []; } catch (e) { return []; } }
		var bs = document.querySelectorAll('[data-fx2-fav]');
		function paint() {
			var f = favs();
			bs.forEach(function (b) {
				var on = f.indexOf(parseInt(b.getAttribute('data-fx2-fav'), 10)) !== -1;
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
				b.classList.toggle('is-on', on);
				b.querySelector('[aria-hidden]').textContent = on ? '♥' : '♡';
				var l = b.querySelector('[data-l]'); if (l) l.textContent = on ? 'Αποθηκεύτηκε' : 'Αποθήκευση';
			});
		}
		bs.forEach(function (b) {
			b.addEventListener('click', function () {
				var id = parseInt(b.getAttribute('data-fx2-fav'), 10), f = favs(), i = f.indexOf(id);
				if (i === -1) f.unshift(id); else f.splice(i, 1);
				try { localStorage.setItem('ellada-favs', JSON.stringify(f.slice(0, 60))); } catch (e) {}
				paint();
			});
		});
		paint();
	})();
	</script>
	<?php
}
