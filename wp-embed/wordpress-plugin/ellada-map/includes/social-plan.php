<?php
/**
 * Social, μέρος 2:
 *
 * 1. Carousel συνταγής για το Instagram (1080×1350): εξώφυλλο · υλικά · βήματα · μυστικά · «όλη η συνταγή στο site».
 * 2. «Πρόγραμμα»: κάθε εβδομάδα προτείνεται μόνο του ένα πρόγραμμα αναρτήσεων από ό,τι υπάρχει στο site
 *    (συνταγή της εβδομάδας, έθιμα των γιορτών, νηστίσιμες, υλικά του μήνα, story). Ο διαχειριστής εγκρίνει·
 *    με συνδεδεμένους λογαριασμούς ανεβαίνουν στην ώρα τους, αλλιώς μένουν έτοιμα για αντιγραφή/λήψη.
 *
 * Τίποτα δεν στέλνεται χωρίς έγκριση. Δεν αγγίζει το δημόσιο site.
 *
 * @package ellada-map
 */

defined( 'ABSPATH' ) || exit;

/* ═════════════════════ Εργαλεία εικόνας ═════════════════════ */

function ellada_sp_res() {
	return array(
		'big'   => ELLADA_MAP_DIR . 'public/fonts/FiraSansExtraCondensed_800ExtraBold.ttf',
		'small' => ELLADA_MAP_DIR . 'public/fonts/Commissioner_600SemiBold.ttf',
		'logo'  => (string) get_attached_file( 667 ),
	);
}

/** [φάκελος, url] των εικόνων social. */
function ellada_sp_dir() {
	$up = wp_upload_dir();
	$d  = trailingslashit( $up['basedir'] ) . 'ellada-social/';
	wp_mkdir_p( $d );
	return array( $d, trailingslashit( $up['baseurl'] ) . 'ellada-social/' );
}

function ellada_sp_url_to_path( $url ) {
	$up = wp_upload_dir();
	if ( $url && 0 === strpos( $url, $up['baseurl'] ) ) {
		return $up['basedir'] . substr( $url, strlen( $up['baseurl'] ) );
	}
	return '';
}

/** Αναδίπλωση κειμένου σε γραμμές (χωρίς σμίκρυνση). */
function ellada_sp_wrap( $text, $font, $size, $maxw ) {
	$lines = array();
	$cur   = '';
	foreach ( preg_split( '/\s+/u', trim( (string) $text ) ) as $w ) {
		if ( '' === $w ) {
			continue;
		}
		$try = '' === $cur ? $w : $cur . ' ' . $w;
		$bb  = imagettfbbox( $size, 0, $font, $try );
		if ( '' !== $cur && ( $bb[2] - $bb[0] ) > $maxw ) {
			$lines[] = $cur;
			$cur     = $w;
		} else {
			$cur = $try;
		}
	}
	if ( '' !== $cur ) {
		$lines[] = $cur;
	}
	return $lines;
}

function ellada_sp_textw( $text, $font, $size ) {
	$bb = imagettfbbox( $size, 0, $font, $text );
	return $bb[2] - $bb[0];
}

/** «ΣΥΡΕΤΕ →» στοιχισμένο δεξιά στο $xr (το βελάκι ζωγραφίζεται: δεν υπάρχει στη γραμματοσειρά). */
function ellada_sp_swipe( $im, $xr, $y, $col, $font, $size, $label = 'ΣΥΡΕΤΕ' ) {
	$aw = (int) round( $size * 1.3 );
	$tw = ellada_sp_textw( $label, $font, $size );
	$x  = $xr - $aw - 12 - $tw;
	imagettftext( $im, $size, 0, $x, $y, $col, $font, $label );
	$cy = $y - (int) round( $size * 0.42 );
	$t  = max( 2, (int) round( $size / 9 ) );
	imagesetthickness( $im, $t );
	imageline( $im, $xr - $aw, $cy, $xr - 2, $cy, $col );
	imageline( $im, $xr - 2, $cy, $xr - (int) ( $size * 0.45 ), $cy - (int) ( $size * 0.42 ), $col );
	imageline( $im, $xr - 2, $cy, $xr - (int) ( $size * 0.45 ), $cy + (int) ( $size * 0.42 ), $col );
	imagesetthickness( $im, 1 );
	return $tw + 12 + $aw;
}

function ellada_sp_colors( $im ) {
	return array(
		'pet'  => imagecolorallocate( $im, 23, 76, 75 ),
		'dark' => imagecolorallocate( $im, 18, 60, 59 ),
		'gold' => imagecolorallocate( $im, 210, 154, 72 ),
		'crem' => imagecolorallocate( $im, 246, 242, 233 ),
		'ink'  => imagecolorallocate( $im, 52, 59, 57 ),
		'mute' => imagecolorallocate( $im, 88, 97, 94 ),
		'soft' => imagecolorallocate( $im, 169, 189, 184 ),
		'line' => imagecolorallocate( $im, 221, 213, 196 ),
		'terr' => imagecolorallocate( $im, 168, 70, 26 ),
		'card' => imagecolorallocate( $im, 250, 248, 242 ),
	);
}

/* Διαστάσεις των διαφανειών (1080×1350). */
const ELLADA_SP_W  = 1080;
const ELLADA_SP_H  = 1350;
const ELLADA_SP_X  = 72;
const ELLADA_SP_CY = 486;   // αρχή περιεχομένου
const ELLADA_SP_CB = 1236;  // τέλος περιεχομένου

/** Ύψος ενός στοιχείου διαφάνειας (για τη σελιδοποίηση) — ίδιοι αριθμοί με τη σχεδίαση. */
function ellada_sp_measure( $kind, $row, $res ) {
	if ( 'ing' === $kind ) {
		if ( ! empty( $row['sec'] ) && '' === $row['item'] ) {
			return 58;
		}
		$it = ellada_sp_wrap( $row['item'] . ( $row['note'] ? ' · ' . $row['note'] : '' ), $res['small'], 29, ELLADA_SP_W - ELLADA_SP_X - 300 );
		$qt = $row['qty'] ? ellada_sp_wrap( $row['qty'], $res['small'], 29, 196 ) : array( '' );
		return max( count( $it ), count( $qt ) ) * 42 + 14 + ( ! empty( $row['sec'] ) ? 58 : 0 );
	}
	if ( 'steps' === $kind ) {
		$l = ellada_sp_wrap( $row['text'], $res['small'], 30, ELLADA_SP_W - ELLADA_SP_X - 164 );
		return max( 64, count( $l ) * 44 ) + 30;
	}
	$l = ellada_sp_wrap( $row, $res['small'], 31, ELLADA_SP_W - ELLADA_SP_X - 124 );
	return count( $l ) * 45 + 28;
}

/** Χωρίζει στοιχεία σε σελίδες: [[στοιχεία], …]. */
function ellada_sp_paginate( $kind, array $rows, $res, $max_per_page = 99 ) {
	$avail = ELLADA_SP_CB - ELLADA_SP_CY;
	$pages = array();
	$cur   = array();
	$h     = 0;
	foreach ( $rows as $r ) {
		$rh = min( $avail, ellada_sp_measure( $kind, $r, $res ) );
		if ( $cur && ( $h + $rh > $avail || count( $cur ) >= $max_per_page ) ) {
			$pages[] = $cur;
			$cur     = array();
			$h       = 0;
		}
		$cur[] = $r;
		$h    += $rh;
	}
	if ( $cur ) {
		$pages[] = $cur;
	}
	return $pages;
}

/** Κεφαλίδα/υποσέλιδο των ανοιχτόχρωμων διαφανειών. */
function ellada_sp_frame( $im, $col, $res, $s ) {
	$w = ELLADA_SP_W;
	$h = ELLADA_SP_H;
	$x = ELLADA_SP_X;
	imagefilledrectangle( $im, 0, 0, $w, $h, $col['crem'] );
	imagefilledrectangle( $im, 0, 0, $w, 150, $col['pet'] );
	ellada_social_png( $im, $res['logo'], $x, 44, 232 );
	if ( ! empty( $s['total'] ) ) {
		$t = $s['n'] . ' / ' . $s['total'];
		imagettftext( $im, 26, 0, $w - $x - ellada_sp_textw( $t, $res['small'], 26 ), 92, $col['gold'], $res['small'], $t );
	}
	imagettftext( $im, 25, 0, $x, 236, $col['terr'], $res['small'], ellada_social_caps( $s['eyebrow'] ) );
	list( $size, $lines ) = ellada_social_fit( ellada_social_caps( $s['title'] ), $res['big'], 70, $w - 2 * $x, 2, 44 );
	$y = 236 + 26 + $size;
	foreach ( $lines as $ln ) {
		imagettftext( $im, $size, 0, $x, $y, $col['pet'], $res['big'], $ln );
		$y += (int) round( $size * 1.06 );
	}
	imagefilledrectangle( $im, $x, ELLADA_SP_CY - 40, $x + 90, ELLADA_SP_CY - 34, $col['gold'] );
	imagettftext( $im, 23, 0, $x, $h - 62, $col['mute'], $res['small'], 'elladastopiato.gr' );
	if ( empty( $s['last'] ) ) {
		ellada_sp_swipe( $im, $w - $x, $h - 62, $col['pet'], $res['small'], 23 );
	}
	imagefilledrectangle( $im, 0, $h - 16, $w, $h, $col['gold'] );
}

/**
 * Μία διαφάνεια. $s: type (ing|steps|tips|cta), n, total, eyebrow, title, rows, more, region, last.
 */
function ellada_sp_slide( $path, array $s ) {
	$res = ellada_sp_res();
	$im  = imagecreatetruecolor( ELLADA_SP_W, ELLADA_SP_H );
	imagealphablending( $im, true );
	$col = ellada_sp_colors( $im );
	$w   = ELLADA_SP_W;
	$h   = ELLADA_SP_H;
	$x   = ELLADA_SP_X;

	if ( 'cta' === $s['type'] ) {
		imagefilledrectangle( $im, 0, 0, $w, $h, $col['pet'] );
		ellada_social_png( $im, $res['logo'], $x, 64, 260 );
		if ( ! empty( $s['total'] ) ) {
			$t = $s['n'] . ' / ' . $s['total'];
			imagettftext( $im, 26, 0, $w - $x - ellada_sp_textw( $t, $res['small'], 26 ), 112, $col['gold'], $res['small'], $t );
		}
		if ( ! ellada_social_map( $im, (string) ( $s['region'] ?? '' ), 250, 200, 580 ) ) {
			ellada_social_png( $im, get_attached_file( (int) get_option( 'site_icon' ) ), 390, 230, 300 );
		}
		$y = 790;
		imagettftext( $im, 25, 0, $x, $y, $col['gold'], $res['small'], ellada_social_caps( (string) ( $s['eyebrow'] ?? 'Ελλάδα στο Πιάτο' ) ) );
		list( $size, $lines ) = ellada_social_fit( 'ΟΛΗ Η ΣΥΝΤΑΓΗ, ΒΗΜΑ-ΒΗΜΑ, ΣΤΟ SITE', $res['big'], 96, $w - 2 * $x, 2, 56 );
		$y += 30 + $size;
		foreach ( $lines as $ln ) {
			imagettftext( $im, $size, 0, $x, $y, $col['crem'], $res['big'], $ln );
			$y += (int) round( $size * 1.06 );
		}
		$y += 6;
		foreach ( ellada_sp_wrap( 'Με τις μερίδες που θέλετε και χρονόμετρα στα βήματα. Ο σύνδεσμος είναι στο bio.', $res['small'], 30, $w - 2 * $x ) as $ln ) {
			imagettftext( $im, 30, 0, $x, $y, $col['soft'], $res['small'], $ln );
			$y += 44;
		}
		$by  = max( $y + 10, $h - 250 );
		$lbl = 'ELLADASTOPIATO.GR';
		ellada_social_pill( $im, $x, $by, 520, 92, $col['gold'] );
		imagettftext( $im, 30, 0, $x + (int) ( ( 520 - ellada_sp_textw( $lbl, $res['small'], 30 ) ) / 2 ), $by + 59, $col['dark'], $res['small'], $lbl );
		imagettftext( $im, 25, 0, $x, $by + 140, $col['soft'], $res['small'], 'Αποθηκεύστε την ανάρτηση για να τη βρίσκετε εύκολα.' );
		imagefilledrectangle( $im, 0, $h - 16, $w, $h, $col['gold'] );
		imagejpeg( $im, $path, 88 );
		imagedestroy( $im );
		return file_exists( $path );
	}

	ellada_sp_frame( $im, $col, $res, $s );
	$y = ELLADA_SP_CY;

	if ( 'ing' === $s['type'] ) {
		foreach ( $s['rows'] as $r ) {
			if ( ! empty( $r['sec'] ) ) {
				imagettftext( $im, 24, 0, $x, $y + 30, $col['terr'], $res['small'], ellada_social_caps( $r['sec'] ) );
				$y += 58;
				if ( '' === $r['item'] ) {
					continue;
				}
			}
			$it = ellada_sp_wrap( $r['item'] . ( $r['note'] ? ' · ' . $r['note'] : '' ), $res['small'], 29, $w - $x - 300 );
			$qt = $r['qty'] ? ellada_sp_wrap( $r['qty'], $res['small'], 29, 196 ) : array();
			$yy = $y + 32;
			foreach ( $qt as $ln ) {
				imagettftext( $im, 29, 0, $x, $yy, $col['pet'], $res['small'], $ln );
				$yy += 42;
			}
			$yy = $y + 32;
			foreach ( $it as $ln ) {
				if ( $yy > ELLADA_SP_CB ) {
					break;
				}
				imagettftext( $im, 29, 0, $x + 228, $yy, $col['ink'], $res['small'], $ln );
				$yy += 42;
			}
			$y += max( count( $it ), count( $qt ) ) * 42 + 14;
			imageline( $im, $x + 228, $y - 6, $w - $x, $y - 6, $col['line'] );
		}
	} elseif ( 'steps' === $s['type'] ) {
		foreach ( $s['rows'] as $r ) {
			imagefilledellipse( $im, $x + 32, $y + 32, 64, 64, $col['gold'] );
			$num = (string) $r['n'];
			imagettftext( $im, 34, 0, $x + 32 - (int) ( ellada_sp_textw( $num, $res['big'], 34 ) / 2 ), $y + 49, $col['dark'], $res['big'], $num );
			$l  = ellada_sp_wrap( $r['text'], $res['small'], 30, $w - $x - 164 );
			$yy = $y + 42;
			foreach ( $l as $ln ) {
				if ( $yy > ELLADA_SP_CB + 20 ) {
					break;
				}
				imagettftext( $im, 30, 0, $x + 92, $yy, $col['ink'], $res['small'], $ln );
				$yy += 44;
			}
			$y += max( 64, count( $l ) * 44 ) + 30;
		}
		if ( ! empty( $s['more'] ) ) {
			$t = '+ ακόμα ' . (int) $s['more'] . ( 1 === (int) $s['more'] ? ' βήμα' : ' βήματα' ) . ' στη συνταγή του site';
			ellada_social_pill( $im, $x, min( $y, ELLADA_SP_CB - 60 ), ellada_sp_textw( $t, $res['small'], 26 ) + 56, 62, $col['pet'] );
			imagettftext( $im, 26, 0, $x + 28, min( $y, ELLADA_SP_CB - 60 ) + 41, $col['crem'], $res['small'], $t );
		}
	} else { // tips
		foreach ( $s['rows'] as $r ) {
			imagefilledellipse( $im, $x + 14, $y + 22, 18, 18, $col['gold'] );
			$yy = $y + 32;
			foreach ( ellada_sp_wrap( $r, $res['small'], 31, $w - $x - 124 ) as $ln ) {
				imagettftext( $im, 31, 0, $x + 52, $yy, $col['ink'], $res['small'], $ln );
				$yy += 45;
			}
			$y = $yy - 32 + 28;
		}
	}
	imagejpeg( $im, $path, 88 );
	imagedestroy( $im );
	return file_exists( $path );
}

/** Εξώφυλλο carousel = η εικόνα του post + «Σύρετε →». */
function ellada_sp_cover( $src, $path, $total ) {
	$res = ellada_sp_res();
	$im  = @imagecreatefromjpeg( $src ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( ! $im ) {
		return false;
	}
	imagealphablending( $im, true );
	$col = ellada_sp_colors( $im );
	$t   = 'ΣΥΡΕΤΕ ΓΙΑ ΤΗ ΣΥΝΤΑΓΗ';
	$pw  = ellada_sp_textw( $t, $res['small'], 24 ) + 12 + 31 + 56;
	ellada_social_pill( $im, ELLADA_SP_W - ELLADA_SP_X - $pw, ELLADA_SP_H - 112, $pw, 64, $col['gold'] );
	ellada_sp_swipe( $im, ELLADA_SP_W - ELLADA_SP_X - 28, ELLADA_SP_H - 68, $col['dark'], $res['small'], 24, $t );
	$c = '1 / ' . $total;
	ellada_social_pill( $im, ELLADA_SP_W - ELLADA_SP_X - 120, 60, 120, 54, $col['dark'] );
	imagettftext( $im, 22, 0, ELLADA_SP_W - ELLADA_SP_X - 60 - (int) ( ellada_sp_textw( $c, $res['small'], 22 ) / 2 ), 96, $col['crem'], $res['small'], $c );
	imagejpeg( $im, $path, 88 );
	imagedestroy( $im );
	return file_exists( $path );
}

/* ═════════════════════ Carousel συνταγής ═════════════════════ */

/** Οι διαφάνειες (εκτός εξωφύλλου) μιας συνταγής. */
function ellada_sp_carousel_specs( $id ) {
	$res   = ellada_sp_res();
	$c     = ellada_social_ctx( $id );
	$title = $c['title'];

	$ing = array();
	$sec = '';
	foreach ( array_filter( (array) get_field( 'ingredients', $id ), 'is_array' ) as $r ) {
		$s    = trim( wp_strip_all_tags( (string) ( $r['section'] ?? '' ) ) );
		$item = trim( wp_strip_all_tags( (string) ( $r['item'] ?? '' ) ) );
		if ( '' === $s && '' === $item ) {
			continue;
		}
		$ing[] = array(
			'sec'  => ( $s && $s !== $sec ) ? $s : '',
			'item' => $item ? mb_strtoupper( mb_substr( $item, 0, 1 ) ) . mb_substr( $item, 1 ) : '',
			// ⅓ ⅔ ⅛ δεν υπάρχουν στη γραμματοσειρά.
			'qty'  => strtr( trim( wp_strip_all_tags( (string) ( $r['quantity'] ?? '' ) ) ), array( '⅓' => '1/3', '⅔' => '2/3', '⅛' => '1/8', '⅕' => '1/5' ) ),
			'note' => trim( wp_strip_all_tags( (string) ( $r['note'] ?? '' ) ) ),
		);
		if ( $s ) {
			$sec = $s;
		}
	}
	$steps = array();
	$n     = 0;
	foreach ( array_filter( (array) get_field( 'steps', $id ), 'is_array' ) as $r ) {
		$t = ellada_social_plain( str_replace( array( '<br>', '<br/>', '<br />' ), ' ', (string) ( $r['text'] ?? '' ) ) );
		if ( '' !== $t ) {
			$steps[] = array(
				'n'    => ++$n,
				'text' => $t,
			);
		}
	}
	$tips = array();
	$raw  = trim( wp_strip_all_tags( (string) get_post_meta( $id, 'tips', true ) ) );
	if ( $raw ) {
		$tips = array_values( array_filter( array_map( 'trim', preg_split( '/(?<=[.!;])\s+|\n+/u', $raw ) ) ) );
		$tp   = ellada_sp_paginate( 'tips', $tips, $res );
		$tips = $tp ? array_slice( $tp[0], 0, 4 ) : array();
	}

	$budget = 10 - 2 - ( $tips ? 1 : 0 );
	$ipages = $ing ? ellada_sp_paginate( 'ing', $ing, $res ) : array();
	if ( count( $ipages ) > 3 ) {
		$ipages = array_slice( $ipages, 0, 3 );
	}
	$spages = $steps ? ellada_sp_paginate( 'steps', $steps, $res, 4 ) : array();
	$smax   = max( 1, $budget - count( $ipages ) );
	$more   = 0;
	if ( count( $spages ) > $smax ) {
		$spages = array_slice( $spages, 0, $smax );
		$last   = end( $spages );
		$more   = count( $steps ) - (int) end( $last )['n'];
	}

	$specs = array();
	$serv  = $c['servings'] ? ' · για ' . $c['servings'] . ' μερίδες' : '';
	foreach ( $ipages as $i => $rows ) {
		$specs[] = array(
			'type'    => 'ing',
			'eyebrow' => 'Υλικά' . ( 0 === $i ? $serv : ' (συνέχεια)' ),
			'title'   => $title,
			'rows'    => $rows,
		);
	}
	$ns = count( $spages );
	foreach ( $spages as $i => $rows ) {
		$a       = $rows[0]['n'];
		$b       = end( $rows )['n'];
		$specs[] = array(
			'type'    => 'steps',
			'eyebrow' => ( $a === $b ? 'Βήμα ' . $a : 'Βήματα ' . $a . '–' . $b ) . ' από ' . count( $steps ),
			'title'   => $title,
			'rows'    => $rows,
			'more'    => ( $i === $ns - 1 ) ? $more : 0,
		);
	}
	if ( $tips ) {
		$specs[] = array(
			'type'    => 'tips',
			'eyebrow' => 'Μυστικά επιτυχίας',
			'title'   => $title,
			'rows'    => $tips,
		);
	}
	$specs[] = array(
		'type'    => 'cta',
		'eyebrow' => $c['from'] ? 'Συνταγή από ' . $c['from'] : 'Ελλάδα στο Πιάτο',
		'region'  => $c['region'],
	);
	return $specs;
}

/** Οι εικόνες του carousel (URLs, με σειρά). */
function ellada_sp_carousel( $id, $force = false ) {
	if ( ! function_exists( 'imagettftext' ) || ! function_exists( 'get_field' ) ) {
		return array();
	}
	$specs = ellada_sp_carousel_specs( $id );
	$ig    = ellada_social_image( $id, 'ig' );
	$igp   = ellada_sp_url_to_path( $ig );
	$key   = substr( md5( wp_json_encode( array( $specs, $ig, 'c1' ) ) ), 0, 10 );
	$total = count( $specs ) + 1;
	list( $dir, $url ) = ellada_sp_dir();
	$names = array();
	for ( $i = 1; $i <= $total; $i++ ) {
		$names[] = 'carousel-' . $id . '-' . $key . '-' . $i . '.jpg';
	}
	$have = ! $force;
	foreach ( $names as $f ) {
		if ( ! file_exists( $dir . $f ) ) {
			$have = false;
		}
	}
	if ( ! $have ) {
		foreach ( (array) glob( $dir . 'carousel-' . $id . '-*.jpg' ) as $old ) {
			@unlink( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		if ( ! $igp || ! ellada_sp_cover( $igp, $dir . $names[0], $total ) ) {
			return array();
		}
		foreach ( $specs as $i => $s ) {
			$s['n']     = $i + 2;
			$s['total'] = $total;
			$s['last']  = ( $i === count( $specs ) - 1 );
			ellada_sp_slide( $dir . $names[ $i + 1 ], $s );
		}
	}
	return array_map(
		function ( $f ) use ( $url ) {
			return $url . $f;
		},
		$names
	);
}

/** Λεζάντα carousel: όπως του post, με πρόσκληση να σύρουν. */
function ellada_sp_carousel_text( $ig ) {
	$parts = explode( "\n\n", (string) $ig, 2 );
	return $parts[0] . "\n👉 Σύρετε για τα υλικά και τα βήματα" . ( isset( $parts[1] ) ? "\n\n" . $parts[1] : '' );
}

/* ═════════════════════ Αποστολή (κοινή) ═════════════════════ */

/** Instagram: μία εικόνα, carousel (2–10) ή story. */
function ellada_sp_ig_publish( $tg, array $imgs, $caption, $story = false ) {
	if ( ! $tg ) {
		return new WP_Error( 'conn', 'Δεν υπάρχει σύνδεση με Facebook/Instagram.' );
	}
	if ( empty( $tg['ig'] ) ) {
		return new WP_Error( 'ig', 'Η Σελίδα δεν έχει συνδεδεμένο επαγγελματικό λογαριασμό Instagram.' );
	}
	$imgs = array_values( array_filter( $imgs ) );
	if ( ! $imgs ) {
		return new WP_Error( 'img', 'Δεν υπάρχει εικόνα.' );
	}
	if ( $story || 1 === count( $imgs ) ) {
		$args = array(
			'image_url'    => $imgs[0],
			'access_token' => $tg['token'],
		);
		if ( $story ) {
			$args['media_type'] = 'STORIES';
		} else {
			$args['caption'] = (string) $caption;
		}
		$m = ellada_social_api( 'POST', $tg['ig'] . '/media', $args );
	} else {
		$kids = array();
		foreach ( array_slice( $imgs, 0, 10 ) as $u ) {
			$k = ellada_social_api(
				'POST',
				$tg['ig'] . '/media',
				array(
					'image_url'        => $u,
					'is_carousel_item' => 'true',
					'access_token'     => $tg['token'],
				)
			);
			if ( is_wp_error( $k ) ) {
				return $k;
			}
			$kids[] = $k['id'];
		}
		$m = ellada_social_api(
			'POST',
			$tg['ig'] . '/media',
			array(
				'media_type'   => 'CAROUSEL',
				'children'     => implode( ',', $kids ),
				'caption'      => (string) $caption,
				'access_token' => $tg['token'],
			)
		);
	}
	if ( is_wp_error( $m ) ) {
		return $m;
	}
	$pub = null;
	for ( $i = 0; $i < 8; $i++ ) {
		$pub = ellada_social_api(
			'POST',
			$tg['ig'] . '/media_publish',
			array(
				'creation_id'  => $m['id'],
				'access_token' => $tg['token'],
			)
		);
		if ( ! is_wp_error( $pub ) ) {
			break;
		}
		sleep( 3 );
	}
	if ( is_wp_error( $pub ) ) {
		return $pub;
	}
	$link = '';
	$pm   = ellada_social_api(
		'GET',
		$pub['id'],
		array(
			'fields'       => 'permalink',
			'access_token' => $tg['token'],
		)
	);
	if ( ! is_wp_error( $pm ) ) {
		$link = (string) ( $pm['permalink'] ?? '' );
	}
	return array(
		'id'   => $pub['id'],
		'link' => $link,
	);
}

/** Facebook: με σύνδεσμο (κάρτα του site) ή με φωτογραφία. */
function ellada_sp_fb_publish( $tg, $text, $link = '', $img = '' ) {
	if ( ! $tg ) {
		return new WP_Error( 'conn', 'Δεν υπάρχει σύνδεση με Facebook/Instagram.' );
	}
	if ( $img ) {
		$r = ellada_social_api(
			'POST',
			$tg['id'] . '/photos',
			array(
				'url'          => $img,
				'message'      => (string) $text,
				'access_token' => $tg['token'],
			)
		);
		$pid = is_wp_error( $r ) ? '' : (string) ( $r['post_id'] ?? ( $r['id'] ?? '' ) );
	} else {
		$r   = ellada_social_api(
			'POST',
			$tg['id'] . '/feed',
			array(
				'message'      => (string) $text,
				'link'         => (string) $link,
				'access_token' => $tg['token'],
			)
		);
		$pid = is_wp_error( $r ) ? '' : (string) ( $r['id'] ?? '' );
	}
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	return array(
		'id'   => $pid,
		'link' => 'https://www.facebook.com/' . $pid,
	);
}

/* ═════════════════════ Κάρτες προγράμματος (έθιμα, νηστίσιμες, εποχή) ═════════════════════ */

/**
 * Πετρόλ κάρτα 1080×1350. $o: eyebrow, title, body, list[], photo (path), region, n, total.
 */
function ellada_sp_card( array $o ) {
	if ( ! function_exists( 'imagettftext' ) ) {
		return '';
	}
	$o += array(
		'eyebrow' => '',
		'title'   => '',
		'body'    => '',
		'list'    => array(),
		'photo'   => '',
		'region'  => '',
		'n'       => 0,
		'total'   => 0,
	);
	list( $dir, $url ) = ellada_sp_dir();
	$name = 'plan-' . substr( md5( wp_json_encode( array( $o, $o['photo'] && file_exists( $o['photo'] ) ? filemtime( $o['photo'] ) : 0, 'p1' ) ) ), 0, 14 ) . '.jpg';
	if ( file_exists( $dir . $name ) ) {
		return $url . $name;
	}
	$res = ellada_sp_res();
	$w   = ELLADA_SP_W;
	$h   = ELLADA_SP_H;
	$x   = ELLADA_SP_X;
	$im  = imagecreatetruecolor( $w, $h );
	imagealphablending( $im, true );
	$col = ellada_sp_colors( $im );
	imagefilledrectangle( $im, 0, 0, $w, $h, $col['pet'] );

	$photo = $o['photo'] && file_exists( $o['photo'] ) && ellada_social_cover( $im, $o['photo'], 0, 0, $w, 600 );
	if ( $photo ) {
		for ( $i = 0; $i < 200; $i++ ) {
			$a = (int) round( 127 * ( 1 - pow( $i / 200, 1.6 ) ) );
			imageline( $im, 0, 400 + $i, $w, 400 + $i, imagecolorallocatealpha( $im, 23, 76, 75, $a ) );
		}
		for ( $i = 0; $i < 180; $i++ ) {
			$a = (int) round( 127 - 70 * pow( 1 - $i / 180, 1.5 ) );
			imageline( $im, 0, $i, $w, $i, imagecolorallocatealpha( $im, 10, 36, 35, $a ) );
		}
		$y = 640;
	} else {
		$dot = imagecolorallocate( $im, 31, 88, 86 );
		for ( $i = 14; $i < $w; $i += 30 ) {
			for ( $j = 14; $j < 240; $j += 30 ) {
				imagefilledellipse( $im, $i, $j, 4, 4, $dot );
			}
		}
		if ( $o['region'] ) {
			ellada_social_map( $im, $o['region'], $w - $x - 330, 46, 330 );
		}
		$y = 380;
	}
	ellada_social_png( $im, $res['logo'], $x, 56, 240 );
	if ( $o['total'] > 1 ) {
		$t = $o['n'] . ' / ' . $o['total'];
		ellada_social_pill( $im, $x, 140, ellada_sp_textw( $t, $res['small'], 22 ) + 40, 50, $col['dark'] );
		imagettftext( $im, 22, 0, $x + 20, 174, $col['crem'], $res['small'], $t );
	}
	imagettftext( $im, 25, 0, $x, $y, $col['gold'], $res['small'], ellada_social_caps( $o['eyebrow'] ) );
	list( $size, $lines ) = ellada_social_fit( ellada_social_caps( $o['title'] ), $res['big'], $photo ? 84 : 100, $w - 2 * $x, 3, 50 );
	$y += 24 + $size;
	foreach ( $lines as $ln ) {
		imagettftext( $im, $size, 0, $x, $y, $col['crem'], $res['big'], $ln );
		$y += (int) round( $size * 1.06 );
	}
	$y += 26;
	$lim = $h - 130;
	foreach ( preg_split( '/\n+/u', (string) $o['body'] ) as $para ) {
		foreach ( ellada_sp_wrap( $para, $res['small'], 31, $w - 2 * $x ) as $ln ) {
			if ( $y + 30 > $lim ) {
				break 2;
			}
			imagettftext( $im, 31, 0, $x, $y + 30, $col['crem'], $res['small'], $ln );
			$y += 46;
		}
		$y += 14;
	}
	foreach ( (array) $o['list'] as $li ) {
		$l = ellada_sp_wrap( $li, $res['small'], 30, $w - 2 * $x - 40 );
		if ( $y + 30 + ( count( $l ) - 1 ) * 44 > $lim ) {
			break;
		}
		imagefilledellipse( $im, $x + 9, $y + 20, 14, 14, $col['gold'] );
		foreach ( $l as $ln ) {
			imagettftext( $im, 30, 0, $x + 40, $y + 30, $col['crem'], $res['small'], $ln );
			$y += 44;
		}
		$y += 12;
	}
	imagettftext( $im, 23, 0, $x, $h - 52, $col['soft'], $res['small'], 'elladastopiato.gr' );
	if ( $o['total'] > 1 && $o['n'] < $o['total'] ) {
		ellada_sp_swipe( $im, $w - $x, $h - 52, $col['gold'], $res['small'], 23 );
	}
	imagefilledrectangle( $im, 0, $h - 16, $w, $h, $col['gold'] );
	imagejpeg( $im, $dir . $name, 88 );
	imagedestroy( $im );
	return file_exists( $dir . $name ) ? $url . $name : '';
}

/* ═════════════════════ Πρόγραμμα ═════════════════════ */

function ellada_sp_plan() {
	$p = get_option( 'ellada_social_plan', array() );
	return is_array( $p ) ? $p : array();
}

function ellada_sp_plan_save( $p ) {
	ksort( $p );
	update_option( 'ellada_social_plan', $p, false );
}

function ellada_sp_types() {
	return array(
		'feat'    => array( 'Συνταγή της εβδομάδας', 19 ),
		'feast'   => array( 'Έθιμο της γιορτής', 10 ),
		'fasting' => array( 'Νηστίσιμες της εβδομάδας', 19 ),
		'recipe'  => array( 'Συνταγή', 19 ),
		'produce' => array( 'Υλικά του μήνα', 13 ),
		'story'   => array( 'Story', 11 ),
		'evergreen' => array( 'Από το αρχείο', 12 ),
	);
}

function ellada_sp_months_acc() {
	return array( 1 => 'Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο' );
}

function ellada_sp_days() {
	return array( 1 => 'Δευτέρα', 'Τρίτη', 'Τετάρτη', 'Πέμπτη', 'Παρασκευή', 'Σάββατο', 'Κυριακή' );
}

/** Συνταγές που ανέβηκαν ή είναι στο πρόγραμμα τις τελευταίες $days μέρες (για να μην επαναλαμβάνονται). */
function ellada_sp_used( array $plan, $days = 45 ) {
	$min  = time() - $days * DAY_IN_SECONDS;
	$used = array();
	foreach ( $plan as $it ) {
		if ( ! empty( $it['recipe'] ) && 'skipped' !== ( $it['status'] ?? '' ) && $it['ts'] >= $min && 'story' !== $it['type'] ) {
			$used[] = (int) $it['recipe'];
		}
	}
	return $used;
}

/** Η «συνταγή της εβδομάδας» για την εβδομάδα μιας ημερομηνίας (ίδια με της αρχικής). */
function ellada_sp_feat_for( DateTimeImmutable $d ) {
	if ( ! function_exists( 'ellada_feat_week' ) ) {
		return 0;
	}
	static $memo = array();
	$want = ellada_feat_week( $d );
	if ( $want === ellada_feat_week() ) {
		return (int) ellada_feat_auto_id();
	}
	if ( isset( $memo[ $want ] ) ) {
		return $memo[ $want ];
	}
	// Εβδομάδα-εβδομάδα από την τρέχουσα, με το ίδιο ιστορικό που θα έχει η αρχική.
	$st   = ellada_feat_state();
	$hist = (array) ( $st['history'] ?? array() );
	array_unshift( $hist, array( ellada_feat_week(), (int) ellada_feat_auto_id() ) );
	$now = ellada_feat_now();
	$w   = $now->setTime( 12, 0 )->modify( '-' . ( (int) $now->format( 'N' ) - 1 ) . ' days' );
	for ( $i = 0; $i < 10; $i++ ) {
		$w  = $w->modify( '+7 days' );
		$wk = ellada_feat_week( $w );
		$id = (int) ellada_feat_pick( $w, $hist );
		array_unshift( $hist, array( $wk, $id ) );
		$memo[ $wk ] = $id;
		if ( $wk === $want ) {
			return $id;
		}
	}
	return 0;
}

/** Διαλέγει συνταγή για ανάρτηση: με φωτογραφία, της εποχής/γιορτής, όχι πρόσφατα ανεβασμένη. */
function ellada_sp_pick_recipe( DateTimeImmutable $d, array $avoid, array $terms = array(), $diet = '' ) {
	$q = array(
		'post_type'      => 'ellada_recipe',
		'post_status'    => 'publish',
		'posts_per_page' => 300,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	if ( $diet ) {
		$q['tax_query'] = array( array( 'taxonomy' => 'recipe_diet', 'field' => 'slug', 'terms' => $diet ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
	$ids    = get_posts( $q );
	$season = function_exists( 'ellada_season_recipes' ) ? ellada_season_recipes( (int) $d->format( 'n' ), 300 ) : array();
	list( $occ ) = function_exists( 'ellada_feat_occ_terms' ) ? ellada_feat_occ_terms( $d ) : array( array() );
	$terms  = $terms ? $terms : $occ;
	$best   = 0;
	$score  = PHP_INT_MIN;
	foreach ( $ids as $id ) {
		$s  = has_post_thumbnail( $id ) ? 100 : 0;
		$s += ( $terms && has_term( $terms, 'recipe_occasion', $id ) ) ? 40 : 0;
		$s += in_array( (int) $id, $season, true ) ? 15 : 0;
		$s -= in_array( (int) $id, $avoid, true ) ? 1000 : 0;
		$s  = $s * 100 + ( crc32( $d->format( 'Y-m-d' ) . ':' . $id ) % 100 );
		if ( $s > $score ) {
			$score = $s;
			$best  = (int) $id;
		}
	}
	return $best;
}

/** Ημερομηνία γιορτής ενός εθίμου σε μια χρονιά (και για Καθαρά Δευτέρα/Πάσχα). */
function ellada_sp_feast_date( array $fe, $year ) {
	$tz = wp_timezone();
	if ( '' !== $fe[2] ) {
		return DateTimeImmutable::createFromFormat( '!Y-m-d', $year . '-' . $fe[2], $tz );
	}
	if ( function_exists( 'ellada_orthodox_easter' ) && in_array( $fe[3], array( 'pasxa', 'kathara-deftera' ), true ) ) {
		$e = ellada_orthodox_easter( (int) $year );
		return 'pasxa' === $fe[3] ? $e : $e->modify( '-48 days' );
	}
	return null;
}

/** Τα έθιμα που πέφτουν σε μια μέρα, ομαδοποιημένα ανά γιορτή: slug => [ετικέτα, [έθιμα]]. */
function ellada_sp_feasts_on( DateTimeImmutable $d ) {
	if ( ! function_exists( 'ellada_customs_all' ) ) {
		return array();
	}
	$out = array();
	foreach ( ellada_customs_all() as $c ) {
		$fd = ellada_sp_feast_date( $c['fe'], (int) $d->format( 'Y' ) );
		if ( $fd && $fd->format( 'Y-m-d' ) === $d->format( 'Y-m-d' ) ) {
			$slug = $c['fe'][3];
			if ( ! isset( $out[ $slug ] ) ) {
				$out[ $slug ] = array( $c['fe'][1], array() );
			}
			$out[ $slug ][1][] = $c;
		}
	}
	return $out;
}

function ellada_sp_tags( array $t ) {
	return implode( ' ', array_values( array_unique( array_filter( array_map( 'ellada_social_tag', $t ) ) ) ) );
}

/** Φτιάχνει μια πρόταση ανάρτησης. */
function ellada_sp_make( $type, DateTimeImmutable $d, array $plan, $extra = null ) {
	$types = ellada_sp_types();
	$ts    = $d->setTime( $types[ $type ][1], 0 )->getTimestamp();
	$it    = array(
		'type'   => $type,
		'ts'     => $ts,
		'label'  => $types[ $type ][0],
		'title'  => '',
		'recipe' => 0,
		'nets'   => array(),
		'status' => 'proposed',
	);
	$used  = ellada_sp_used( $plan );
	$site  = home_url( '/' );

	if ( in_array( $type, array( 'feat', 'recipe', 'story', 'evergreen' ), true ) ) {
		if ( 'evergreen' === $type ) {
			$used[] = ellada_sp_feat_for( $d );
			$used[] = ellada_sp_feat_for( $d->modify( '+7 days' ) );
			$id     = $extra ? (int) $extra : ( function_exists( 'ellada_spro_evergreen_pick' ) ? ellada_spro_evergreen_pick( $d, $used ) : 0 );
		} elseif ( 'recipe' === $type ) {
			foreach ( $plan as $p ) {
				if ( 'feat' === $p['type'] && wp_date( 'o-W', $p['ts'] ) === wp_date( 'o-W', $ts ) ) {
					$used[] = (int) $p['recipe'];
				}
			}
			// Ούτε όσες θα γίνουν «συνταγή της εβδομάδας» τις επόμενες δύο εβδομάδες.
			$used[] = ellada_sp_feat_for( $d->modify( '+7 days' ) );
			$used[] = ellada_sp_feat_for( $d->modify( '+14 days' ) );
			$id     = $extra ? (int) $extra : ellada_sp_pick_recipe( $d, $used );
		} elseif ( 'story' === $type ) {
			$id = 0;
			foreach ( $plan as $p ) {
				if ( 'feat' === $p['type'] && wp_date( 'o-W', $p['ts'] ) === wp_date( 'o-W', $ts ) ) {
					$id = (int) $p['recipe'];
				}
			}
			$id = $extra ? (int) $extra : ( $id ? $id : ellada_sp_feat_for( $d ) );
		} else {
			$id = $extra ? (int) $extra : ellada_sp_feat_for( $d );
		}
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			return null;
		}
		$pk  = ellada_social_get( $id );
		if ( empty( $pk['ig']['img'] ) ) {
			$pk = ellada_social_build( $id );
		}
		$tx           = ellada_social_texts( $id );
		$ig           = ! empty( $pk['ig']['text'] ) ? $pk['ig']['text'] : $tx['ig'];
		$fb           = ! empty( $pk['fb']['text'] ) ? $pk['fb']['text'] : $tx['fb'];
		$it['recipe'] = $id;
		$it['title']  = get_the_title( $id );
		if ( 'story' === $type ) {
			$it['label'] = 'Story · ' . get_the_title( $id );
			$it['nets']  = array(
				'story' => array(
					'text' => $tx['story'],
					'imgs' => array( ellada_social_image( $id, 'story' ) ),
				),
			);
			return $it;
		}
		if ( 'feat' === $type ) {
			$ig = '⭐ Η συνταγή της εβδομάδας' . "\n\n" . ellada_sp_carousel_text( $ig );
			$fb = '⭐ Η συνταγή της εβδομάδας' . "\n\n" . $fb;
			$im = ellada_sp_carousel( $id );
		} elseif ( 'evergreen' === $type ) {
			$head = function_exists( 'ellada_spro_set' ) ? (string) ellada_spro_set( 'tpl_ever' ) : '📚 Από το αρχείο μας';
			$ig   = $head . "\n\n" . ellada_sp_carousel_text( $ig );
			$fb   = $head . "\n\n" . $fb;
			$im   = ellada_sp_carousel( $id );
			if ( ! $im ) {
				$im = array( $pk['ig']['img'] ?? ellada_social_image( $id, 'ig' ) );
			}
		} else {
			$im = array( $pk['ig']['img'] ?? ellada_social_image( $id, 'ig' ) );
		}
		$it['nets'] = array(
			'ig' => array(
				'text' => $ig,
				'imgs' => $im,
			),
			'fb' => array(
				'text' => $fb,
				'link' => get_permalink( $id ),
				'imgs' => array( ellada_social_image( $id, 'fb' ) ),
				'mode' => 'link',
			),
		);
		if ( function_exists( 'ellada_spro_plan_pin' ) ) {
			$pin = ellada_spro_plan_pin( $id );
			if ( $pin ) {
				$it['nets']['pin'] = $pin;
			}
		}
		return $it;
	}

	if ( 'feast' === $type ) {
		list( $label, $customs ) = $extra;
		$customs = array_slice( $customs, 0, 5 );
		$terms   = array(
			'xristougenna'    => array( 'xristougenna' ),
			'protoxronia'     => array( 'protoxronia' ),
			'dodekaimero'     => array( 'xristougenna', 'protoxronia' ),
			'fota'            => array( 'protoxronia', 'xristougenna' ),
			'pasxa'           => array( 'pasxa' ),
			'kathara-deftera' => array( 'sarakosti' ),
		);
		$slug    = $customs[0]['fe'][3];
		$rid     = isset( $terms[ $slug ] ) ? ellada_sp_pick_recipe( $d, $used, $terms[ $slug ] ) : 0;
		if ( $rid && isset( $terms[ $slug ] ) && ! has_term( $terms[ $slug ], 'recipe_occasion', $rid ) ) {
			$rid = 0;
		}
		$imgs = array();
		$n    = count( $customs );
		foreach ( $customs as $i => $c ) {
			$imgs[] = ellada_sp_card(
				array(
					'eyebrow' => ( 0 === $i ? 'Σήμερα · ' : '' ) . $label . ' · ' . $c['place'],
					'title'   => $c['title'],
					'body'    => ellada_social_sentences( implode( ' ', $c['paras'] ), 3 ),
					'region'  => $c['region'],
					'n'       => $i + 1,
					'total'   => $n,
				)
			);
		}
		$c0   = $customs[0];
		$more = array();
		foreach ( array_slice( $customs, 1 ) as $c ) {
			$more[] = '• ' . $c['title'] . ' (' . $c['place'] . ')';
		}
		$body = '✨ ' . $label . ( 1 === $n ? ': ' . $c0['title'] : ': τα έθιμα της ημέρας' ) . "\n\n"
			. ellada_social_sentences( implode( ' ', $c0['paras'] ), 2 ) . "\n📍 " . $c0['place']
			. ( $more ? "\n\nΣύρετε για ακόμα " . ( $n - 1 ) . ":\n" . implode( "\n", $more ) : '' )
			. ( $rid ? "\n\n🍽 Για το τραπέζι της ημέρας: " . get_the_title( $rid ) : '' );
		$page = function_exists( 'ellada_customs_page_url' ) ? ellada_customs_page_url() : $site;
		$it['title']  = $label;
		$it['recipe'] = $rid;
		$it['nets']   = array(
			'ig' => array(
				'text' => $body . "\n\n👉 Όλα τα έθιμα στο elladastopiato.gr (link στο bio)\n\n" . ellada_sp_tags( array( 'ελλαδαστοπιατο', 'εθιμα', 'ηθηκαιεθιμα', $label, $c0['place'], 'παραδοση', 'ελληνικηπαραδοση', 'greektraditions' ) ),
				'imgs' => $imgs,
			),
			'fb' => array(
				'text' => $body . "\n\nΌλα τα έθιμα 👇\n" . $page,
				'link' => $page,
				'imgs' => array( $imgs[0] ),
				'mode' => 'photo',
			),
		);
		return $it;
	}

	if ( 'fasting' === $type ) {
		$occ = function_exists( 'ellada_feat_occ_terms' ) ? ellada_feat_occ_terms( $d ) : array( array(), false, null );
		if ( empty( $occ[1] ) ) {
			return null;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'ellada_recipe',
				'post_status'    => 'publish',
				'posts_per_page' => 30,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => 'recipe_diet', 'field' => 'slug', 'terms' => 'nistisimo' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			)
		);
		if ( count( $ids ) < 2 ) {
			return null;
		}
		usort(
			$ids,
			function ( $a, $b ) use ( $d ) {
				return ( has_post_thumbnail( $b ) <=> has_post_thumbnail( $a ) ) ?: ( crc32( $d->format( 'W' ) . $a ) <=> crc32( $d->format( 'W' ) . $b ) );
			}
		);
		$ids   = array_slice( $ids, 0, 5 );
		$names = array();
		foreach ( $ids as $id ) {
			$r       = function_exists( 'ellada_recipe_region' ) ? ellada_recipe_region( $id ) : '';
			$names[] = get_the_title( $id ) . ( $r ? ' · ' . $r : '' );
		}
		// Ίδια λίστα με πρόσφατη ανάρτηση (λίγες νηστίσιμες ακόμα) → όχι ξανά για 4 εβδομάδες.
		$sig = md5( implode( '|', $ids ) );
		foreach ( $plan as $p ) {
			if ( 'fasting' === $p['type'] && ( $p['sig'] ?? '' ) === $sig && 'skipped' !== $p['status'] && abs( $p['ts'] - $ts ) < 28 * DAY_IN_SECONDS ) {
				return null;
			}
		}
		$it['sig'] = $sig;
		$tid  = (int) get_post_thumbnail_id( $ids[0] );
		$img  = ellada_sp_card(
			array(
				'eyebrow' => $occ[2][0] . ' · νηστίσιμες',
				'title'   => 'Νηστίσιμες της εβδομάδας',
				'list'    => $names,
				'photo'   => $tid ? (string) get_attached_file( $tid ) : '',
			)
		);
		$link = add_query_arg( 'diatrofi', 'nistisimo', get_post_type_archive_link( 'ellada_recipe' ) );
		$txt  = '🌿 Νηστίσιμες της εβδομάδας · ' . $occ[2][0] . "\n\n" . ellada_social_sentences( $occ[2][1], 1 ) . "\n\n" . implode( "\n", array_map( fn( $n ) => '• ' . $n, $names ) );
		$it['title'] = 'Νηστίσιμες της εβδομάδας';
		$it['nets']  = array(
			'ig' => array(
				'text' => $txt . "\n\n👉 Όλες στο elladastopiato.gr (link στο bio)\n\n" . ellada_sp_tags( array( 'ελλαδαστοπιατο', 'νηστισιμα', 'νηστισιμεςσυνταγες', 'λαδερα', $occ[2][0], 'ελληνικηκουζινα', 'vegan', 'greekfood' ) ),
				'imgs' => array( $img ),
			),
			'fb' => array(
				'text' => $txt . "\n\nΌλες οι νηστίσιμες 👇\n" . $link,
				'link' => $link,
				'imgs' => array( $img ),
				'mode' => 'photo',
			),
		);
		return $it;
	}

	if ( 'produce' === $type && function_exists( 'ellada_season_calendar' ) ) {
		$m                    = (int) $d->format( 'n' );
		list( $fruits, $veg ) = ellada_season_calendar()[ $m ];
		$acc                  = ellada_sp_months_acc()[ $m ];
		$rids                 = function_exists( 'ellada_season_recipes' ) ? ellada_season_recipes( $m, 3 ) : array();
		$rt                   = array_map( 'get_the_title', $rids );
		$img                  = ellada_sp_card(
			array(
				'eyebrow' => 'Στον πάγκο',
				'title'   => 'Τι τρώμε τον ' . $acc,
				'body'    => 'Φρούτα: ' . implode( ', ', $fruits ) . "\nΛαχανικά: " . implode( ', ', $veg ),
				'list'    => $rt ? array_map( fn( $t ) => 'Με υλικά της εποχής: ' . $t, array_slice( $rt, 0, 2 ) ) : array(),
			)
		);
		$txt = '🧺 Στον πάγκο τον ' . $acc . "\n\n🍊 Φρούτα: " . implode( ', ', $fruits ) . "\n🥬 Λαχανικά: " . implode( ', ', $veg )
			. ( $rt ? "\n\nΣυνταγές με υλικά της εποχής:\n" . implode( "\n", array_map( fn( $t ) => '• ' . $t, $rt ) ) : '' );
		$link        = get_post_type_archive_link( 'ellada_recipe' );
		$it['title'] = 'Τι τρώμε τον ' . $acc;
		$it['nets']  = array(
			'ig' => array(
				'text' => $txt . "\n\n👉 Οι συνταγές στο elladastopiato.gr (link στο bio)\n\n" . ellada_sp_tags( array( 'ελλαδαστοπιατο', 'εποχικα', 'φρουτατηςεποχης', 'λαχανικα', 'ελληνικηκουζινα', 'τρωμετηςεποχης', 'greekfood', 'seasonalfood' ) ),
				'imgs' => array( $img ),
			),
			'fb' => array(
				'text' => $txt . "\n\nΟι συνταγές 👇\n" . $link,
				'link' => $link,
				'imgs' => array( $img ),
				'mode' => 'photo',
			),
		);
		return $it;
	}
	return null;
}

/** Συμπληρώνει το πρόγραμμα για τις επόμενες $days μέρες (όσα υπάρχουν μένουν όπως είναι). */
function ellada_sp_refresh( $days = 21 ) {
	$plan  = ellada_sp_plan();
	$today = new DateTimeImmutable( 'today', wp_timezone() );
	$old   = $today->modify( '-30 days' )->getTimestamp();
	foreach ( $plan as $k => $it ) {
		if ( (int) $it['ts'] < $old ) {
			unset( $plan[ $k ] );
		}
	}
	for ( $i = 0; $i < $days; $i++ ) {
		$d    = $today->modify( '+' . $i . ' days' );
		$dow  = (int) $d->format( 'N' );
		$ds   = $d->format( 'Y-m-d' );
		$todo = array();
		if ( 1 === $dow ) {
			$todo[] = array( 'feat', null );
		}
		if ( 3 === $dow ) {
			$todo[] = array( 'fasting', null );
		}
		if ( 4 === $dow ) {
			$todo[] = array( 'recipe', null );
		}
		$feasts = ellada_sp_feasts_on( $d );
		// Υλικά του μήνα: 1η Παρασκευή· αν πέφτει γιορτή, το επόμενο Σάββατο.
		$fri = ( 5 === $dow && (int) $d->format( 'j' ) <= 7 );
		$sat = ( 6 === $dow && (int) $d->format( 'j' ) <= 8 && ellada_sp_feasts_on( $d->modify( '-1 day' ) ) );
		if ( ( $fri && ! $feasts ) || $sat ) {
			$todo[] = array( 'produce', null );
		}
		if ( 7 === $dow ) {
			$todo[] = array( 'story', null );
		}
		if ( 6 === $dow && ! $sat && ! $feasts ) {
			$todo[] = array( 'evergreen', null );
		}
		foreach ( $feasts as $slug => $f ) {
			$todo[] = array( 'feast', $f, $slug );
		}
		foreach ( $todo as $t ) {
			$key = $ds . ':' . $t[0] . ( isset( $t[2] ) ? ':' . $t[2] : '' );
			if ( isset( $plan[ $key ] ) ) {
				continue;
			}
			$it = ellada_sp_make( $t[0], $d, $plan, $t[1] );
			if ( $it ) {
				$it['key']    = $key;
				$plan[ $key ] = function_exists( 'ellada_spro_tag_item' ) ? ellada_spro_tag_item( $it ) : $it;
			}
		}
	}
	ellada_sp_plan_save( $plan );
	// Παλιές κάρτες προγράμματος (> 90 μέρες).
	list( $dir ) = ellada_sp_dir();
	foreach ( (array) glob( $dir . 'plan-*.jpg' ) as $f ) {
		if ( filemtime( $f ) < time() - 90 * DAY_IN_SECONDS ) {
			@unlink( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}
	return ellada_sp_plan();
}

/** Ανεβάζει ένα στοιχείο του προγράμματος σε όλα τα δίκτυά του. */
function ellada_sp_send( $key ) {
	$plan = ellada_sp_plan();
	if ( empty( $plan[ $key ] ) ) {
		return new WP_Error( 'x', 'Δεν βρέθηκε η ανάρτηση.' );
	}
	$it   = $plan[ $key ];
	$tg   = ellada_social_target();
	$errs = array();
	foreach ( $it['nets'] as $net => $n ) {
		if ( ! empty( $it['sent'][ $net ] ) || 'pin' === $net ) {
			continue; // το Pinterest ανεβαίνει με το χέρι
		}
		if ( 'fb' === $net ) {
			$r = ellada_sp_fb_publish( $tg, $n['text'], $n['link'] ?? '', 'photo' === ( $n['mode'] ?? '' ) ? ( $n['imgs'][0] ?? '' ) : '' );
		} else {
			$r = ellada_sp_ig_publish( $tg, (array) $n['imgs'], $n['text'], 'story' === $net );
		}
		if ( is_wp_error( $r ) ) {
			$errs[] = ( 'fb' === $net ? 'Facebook' : 'Instagram' ) . ': ' . $r->get_error_message();
		} else {
			$it['sent'][ $net ] = $r['link'] ? $r['link'] : 'ok';
		}
	}
	$it['status'] = $errs ? 'error' : 'sent';
	$it['err']    = implode( ' · ', $errs );
	$it['done']   = $errs ? 0 : time();
	$plan         = ellada_sp_plan();
	$plan[ $key ] = $it;
	ellada_sp_plan_save( $plan );
	return $errs ? new WP_Error( 'send', $it['err'] ) : true;
}
add_action( 'ellada_sp_cron', 'ellada_sp_send' );

function ellada_sp_pending_count() {
	$n   = 0;
	$now = time();
	foreach ( ellada_sp_plan() as $it ) {
		if ( 'proposed' === $it['status'] && $it['ts'] > $now - DAY_IN_SECONDS && $it['ts'] < $now + 7 * DAY_IN_SECONDS ) {
			$n++;
		}
	}
	return $n;
}

/* ═════════════════════ Ενέργειες ═════════════════════ */

add_action(
	'admin_post_ellada_social_plan',
	function () {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'Δεν επιτρέπεται.' );
		}
		check_admin_referer( 'ellada_social_plan' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$do   = sanitize_key( $_POST['do'] ?? '' );
		$key  = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) );
		$plan = ellada_sp_plan();
		$tg   = ellada_social_target();
		$msg  = '';
		$back = admin_url( 'admin.php?page=ellada-social&tab=programma' );

		$approve = function ( $k ) use ( &$plan, $tg ) {
			$it = $plan[ $k ];
			if ( ! in_array( $it['status'], array( 'proposed', 'error', 'approved' ), true ) ) {
				return false;
			}
			if ( $tg ) {
				$ts = max( (int) $it['ts'], time() + 120 );
				wp_clear_scheduled_hook( 'ellada_sp_cron', array( $k ) );
				wp_schedule_single_event( $ts, 'ellada_sp_cron', array( $k ) );
				$plan[ $k ]['status'] = 'scheduled';
				$plan[ $k ]['ts']     = $ts;
			} else {
				$plan[ $k ]['status'] = 'approved';
			}
			return true;
		};

		if ( 'refresh' === $do ) {
			ellada_sp_refresh();
			$msg = 'Το πρόγραμμα ενημερώθηκε.';
		} elseif ( 'approve_all' === $do ) {
			$n = 0;
			foreach ( $plan as $k => $it ) {
				if ( 'proposed' === $it['status'] && $it['ts'] > time() && $it['ts'] < time() + 8 * DAY_IN_SECONDS && $approve( $k ) ) {
					$n++;
				}
			}
			ellada_sp_plan_save( $plan );
			$msg = $n ? 'Εγκρίθηκαν ' . $n . ' αναρτήσεις' . ( $tg ? ' και θα ανέβουν στην ώρα τους.' : '. Θα τις βλέπετε εδώ τη μέρα τους για να τις ανεβάσετε.' ) : 'Δεν υπήρχε κάτι για έγκριση την επόμενη εβδομάδα.';
		} elseif ( $key && isset( $plan[ $key ] ) ) {
			// Αποθήκευση κειμένων/ώρας πρώτα.
			if ( isset( $_POST['text'] ) && is_array( $_POST['text'] ) ) {
				foreach ( $plan[ $key ]['nets'] as $net => $n ) {
					if ( isset( $_POST['text'][ $net ] ) ) {
						$plan[ $key ]['nets'][ $net ]['text'] = sanitize_textarea_field( wp_unslash( $_POST['text'][ $net ] ) );
					}
				}
			}
			$when = sanitize_text_field( wp_unslash( $_POST['when'] ?? '' ) );
			if ( $when ) {
				$ts = ( new DateTime( $when, wp_timezone() ) )->getTimestamp();
				if ( $ts !== (int) $plan[ $key ]['ts'] ) {
					$plan[ $key ]['ts'] = $ts;
					if ( 'scheduled' === $plan[ $key ]['status'] ) {
						wp_clear_scheduled_hook( 'ellada_sp_cron', array( $key ) );
						wp_schedule_single_event( max( $ts, time() + 60 ), 'ellada_sp_cron', array( $key ) );
					}
				}
			}
			$it = $plan[ $key ];
			if ( 'approve' === $do ) {
				$approve( $key );
				$msg = $tg ? 'Εγκρίθηκε — θα ανέβει ' . wp_date( 'l j/n, H:i', (int) $plan[ $key ]['ts'] ) . '.' : 'Εγκρίθηκε. Τη μέρα της θα τη βρείτε εδώ έτοιμη για ανέβασμα.';
			} elseif ( 'skip' === $do ) {
				wp_clear_scheduled_hook( 'ellada_sp_cron', array( $key ) );
				$plan[ $key ]['status'] = 'skipped';
				$msg                    = 'Παραλείφθηκε.';
			} elseif ( 'unskip' === $do || 'unapprove' === $do ) {
				wp_clear_scheduled_hook( 'ellada_sp_cron', array( $key ) );
				$plan[ $key ]['status'] = 'proposed';
				$msg                    = 'Επέστρεψε στις προτάσεις.';
			} elseif ( 'done' === $do ) {
				wp_clear_scheduled_hook( 'ellada_sp_cron', array( $key ) );
				$plan[ $key ]['status'] = 'sent';
				$plan[ $key ]['done']   = time();
				$plan[ $key ]['manual'] = 1;
				$msg                    = 'Σημειώθηκε ως ανεβασμένη ✓';
			} elseif ( 'swap' === $do && in_array( $it['type'], array( 'recipe', 'feat', 'story', 'evergreen' ), true ) ) {
				$d     = ( new DateTimeImmutable( '@' . $it['ts'] ) )->setTimezone( wp_timezone() );
				$avoid = array_merge( ellada_sp_used( $plan ), (array) ( $it['tried'] ?? array() ), array( (int) $it['recipe'] ) );
				$nid   = 'evergreen' === $it['type'] && function_exists( 'ellada_spro_evergreen_pick' ) ? ellada_spro_evergreen_pick( $d, $avoid ) : ellada_sp_pick_recipe( $d, $avoid );
				if ( $nid && $nid !== (int) $it['recipe'] ) {
					$new = ellada_sp_make( $it['type'], $d->setTime( 0, 0 ), $plan, $nid );
					if ( $new ) {
						$new['key']     = $key;
						$new['ts']      = $it['ts'];
						$new['tried']   = array_values( array_unique( array_merge( (array) ( $it['tried'] ?? array() ), array( (int) $it['recipe'] ) ) ) );
						$plan[ $key ]   = function_exists( 'ellada_spro_tag_item' ) ? ellada_spro_tag_item( $new ) : $new;
						$msg            = 'Άλλαξε σε: ' . get_the_title( $nid );
					}
				} else {
					$msg = 'Δεν βρέθηκε άλλη κατάλληλη συνταγή.';
				}
			} elseif ( 'send' === $do ) {
				ellada_sp_plan_save( $plan );
				$r    = ellada_sp_send( $key );
				$msg  = is_wp_error( $r ) ? 'Σφάλμα: ' . $r->get_error_message() : 'Ανέβηκε ✓';
				$plan = ellada_sp_plan();
			} else {
				$msg = 'Αποθηκεύτηκε.';
			}
			ellada_sp_plan_save( $plan );
		}
		// phpcs:enable
		wp_safe_redirect( add_query_arg( 'esm', rawurlencode( $msg ), $back ) . '#' . rawurlencode( str_replace( ':', '-', $key ) ) );
		exit;
	}
);

/* Λήψη όλων των εικόνων μιας ανάρτησης σε zip. */
add_action(
	'admin_post_ellada_social_zip',
	function () {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'Δεν επιτρέπεται.' );
		}
		check_admin_referer( 'ellada_social_zip' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$rid  = (int) ( $_GET['recipe'] ?? 0 );
		$key  = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
		// phpcs:enable
		$imgs = array();
		$name = 'elladastopiato';
		if ( $rid ) {
			$p    = ellada_social_get( $rid );
			$imgs = (array) ( $p['carousel']['imgs'] ?? array() );
			$name = 'carousel-' . get_post_field( 'post_name', $rid );
		} elseif ( $key ) {
			$plan = ellada_sp_plan();
			$imgs = (array) ( $plan[ $key ]['nets']['ig']['imgs'] ?? ( $plan[ $key ]['nets']['story']['imgs'] ?? array() ) );
			$name = 'anartisi-' . sanitize_title( str_replace( ':', '-', $key ) );
		}
		if ( ! $imgs || ! class_exists( 'ZipArchive' ) ) {
			wp_die( 'Δεν υπάρχουν εικόνες.' );
		}
		$tmp = wp_tempnam( $name . '.zip' );
		$zip = new ZipArchive();
		$zip->open( $tmp, ZipArchive::OVERWRITE );
		foreach ( array_values( $imgs ) as $i => $u ) {
			$f = ellada_sp_url_to_path( $u );
			if ( $f && file_exists( $f ) ) {
				$zip->addFile( $f, sprintf( '%02d.jpg', $i + 1 ) );
			}
		}
		$zip->close();
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $name . '.zip"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		exit;
	}
);

function ellada_sp_zip_url( $args ) {
	return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'ellada_social_zip' ), $args ), admin_url( 'admin-post.php' ) ), 'ellada_social_zip' );
}

/* ═════════════════════ Οθόνες ═════════════════════ */

function ellada_sp_styles() {
	?>
	<style>
		.esoc .esp-strip{display:flex;gap:8px;overflow-x:auto;padding:4px 0 8px;scroll-snap-type:x mandatory}
		.esoc .esp-strip a{flex:0 0 auto;scroll-snap-align:start}
		.esoc .esp-strip img{height:240px;width:auto;border-radius:10px;border:1px solid var(--l);display:block}
		.esoc .esp-strip.is-sm img{height:150px}
		.esoc .esp-day{margin:26px 0 10px;font-size:15px;font-weight:800;color:var(--p);display:flex;gap:10px;align-items:baseline}
		.esoc .esp-day small{font-weight:600;color:var(--m)}
		.esoc .esp-item{background:#fff;border:1px solid var(--l);border-radius:18px;padding:16px 18px;margin-bottom:12px;display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:18px}
		@media(max-width:1100px){.esoc .esp-item{grid-template-columns:1fr}}
		.esoc .esp-item.is-skipped{opacity:.55}
		.esoc .esp-item.is-today{border-color:var(--g);box-shadow:0 0 0 2px rgba(210,154,72,.25)}
		.esoc .esp-head{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px}
		.esoc .esp-type{font-size:11.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#A8461A}
		.esoc .esp-title{font-size:17px;font-weight:800;color:var(--i);margin:0 0 6px}
		.esoc .esp-item textarea{min-height:150px}
		.esoc .esp-item details{margin-top:8px}
		.esoc .esp-item summary{cursor:pointer;font-weight:600;color:var(--p)}
		.esoc .esp-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;background:#fff;border:1px solid var(--l);border-radius:14px;padding:12px 16px}
		.esoc .esp-alert{background:#FBF1E1;border:1px solid #EBD3A8;border-radius:14px;padding:12px 16px;margin-bottom:14px;font-weight:600;color:#6B4A12}
		.esoc .esoc-chip.is-prop{background:#EEF0E2;color:#4F5530}.esoc .esoc-chip.is-ok{background:#E3EEF0;color:#174C4B}.esoc .esoc-chip.is-skip{background:#EEE;color:#666}
	</style>
	<?php
}

function ellada_sp_chip( $it ) {
	$m = array(
		'proposed'  => array( 'Πρόταση', 'is-prop' ),
		'approved'  => array( 'Εγκρίθηκε · ανεβάστε τη με το χέρι', 'is-ok' ),
		'scheduled' => array( 'Θα ανέβει ' . wp_date( 'D j/n H:i', (int) $it['ts'] ), 'is-sch' ),
		'sent'      => array( 'Ανέβηκε', 'is-sent' ),
		'error'     => array( 'Σφάλμα', 'is-err' ),
		'skipped'   => array( 'Παραλείφθηκε', 'is-skip' ),
	);
	$x = $m[ $it['status'] ] ?? $m['proposed'];
	return '<span class="esoc-chip ' . esc_attr( $x[1] ) . '">' . esc_html( $x[0] ) . '</span>';
}

/** Καρτέλα «Πρόγραμμα». */
function ellada_sp_page_plan( $tg ) {
	$plan = ellada_sp_plan();
	if ( ! $plan || empty( get_transient( 'ellada_sp_fresh' ) ) ) {
		$plan = ellada_sp_refresh();
		set_transient( 'ellada_sp_fresh', 1, 6 * HOUR_IN_SECONDS );
	}
	ellada_sp_styles();
	$today = wp_date( 'Y-m-d' );
	$now   = time();
	$days  = ellada_sp_days();
	$due   = array();
	foreach ( $plan as $k => $it ) {
		if ( 'approved' === $it['status'] && $it['ts'] <= $now + 3 * HOUR_IN_SECONDS ) {
			$due[] = $it;
		}
	}
	$form = function ( $do, $label, $key, $cls = 'button', $confirm = '' ) {
		return '<button class="' . esc_attr( $cls ) . '" name="do" value="' . esc_attr( $do ) . '"' . ( $confirm ? ' data-esoc-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . esc_html( $label ) . '</button>';
	};
	?>
	<?php if ( $due ) : ?>
		<div class="esp-alert" role="status">📣 Σήμερα: <?php echo esc_html( implode( ' · ', array_map( fn( $i ) => $i['label'] . ( $i['title'] && $i['title'] !== $i['label'] ? ' — ' . $i['title'] : '' ), $due ) ) ); ?>. Αντιγράψτε το κείμενο, κατεβάστε τις εικόνες και πατήστε «✓ Το ανέβασα».</div>
	<?php endif; ?>
	<form class="esp-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'ellada_social_plan' ); ?>
		<input type="hidden" name="action" value="ellada_social_plan">
		<span>Το πρόγραμμα φτιάχνεται μόνο του από τη συνταγή της εβδομάδας, τα έθιμα, τη νηστεία και την εποχή. <b>Τίποτα δεν ανεβαίνει χωρίς έγκριση.</b><?php echo $tg ? '' : ' Χωρίς συνδεδεμένους λογαριασμούς, οι εγκεκριμένες σας περιμένουν εδώ τη μέρα τους.'; ?></span>
		<span class="esoc-row">
			<?php echo $form( 'approve_all', 'Έγκριση όλων (7 μέρες)', '', 'button esoc-go', 'Να εγκριθούν όλες οι προτάσεις των επόμενων 7 ημερών;' ); // phpcs:ignore ?>
			<?php echo $form( 'refresh', 'Ανανέωση', '' ); // phpcs:ignore ?>
		</span>
	</form>
	<?php
	$last = '';
	$shown = 0;
	foreach ( $plan as $k => $it ) {
		if ( $it['ts'] < strtotime( 'today', $now ) - ( 'sent' === $it['status'] ? 3 : 1 ) * DAY_IN_SECONDS ) {
			continue;
		}
		$shown++;
		$ds = wp_date( 'Y-m-d', (int) $it['ts'] );
		if ( $ds !== $last ) {
			$last = $ds;
			echo '<h2 class="esp-day">' . esc_html( $days[ (int) wp_date( 'N', (int) $it['ts'] ) ] . ' ' . wp_date( 'j/n', (int) $it['ts'] ) ) . ( $ds === $today ? ' <small>σήμερα</small>' : '' ) . '</h2>';
		}
		$aid   = str_replace( ':', '-', $k );
		$first = reset( $it['nets'] );
		$imgs  = (array) ( $first['imgs'] ?? array() );
		$cls   = 'esp-item' . ( 'skipped' === $it['status'] ? ' is-skipped' : '' ) . ( $ds === $today && in_array( $it['status'], array( 'approved', 'proposed' ), true ) ? ' is-today' : '' );
		?>
		<form id="<?php echo esc_attr( $aid ); ?>" class="<?php echo esc_attr( $cls ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'ellada_social_plan' ); ?>
			<input type="hidden" name="action" value="ellada_social_plan">
			<input type="hidden" name="key" value="<?php echo esc_attr( $k ); ?>">
			<div>
				<div class="esp-head">
					<span class="esp-type"><?php echo esc_html( $it['label'] ); ?></span>
					<?php echo ellada_sp_chip( $it ); // phpcs:ignore ?>
					<span class="esoc-note"><?php echo esc_html( isset( $it['nets']['ig'] ) ? ( count( $imgs ) > 1 ? 'Instagram carousel · ' . count( $imgs ) . ' εικόνες' : 'Instagram post' ) : 'Instagram story' ); ?><?php echo isset( $it['nets']['fb'] ) ? ' + Facebook' : ''; ?><?php echo isset( $it['nets']['pin'] ) ? ' + Pinterest' : ''; ?></span>
				</div>
				<?php if ( $it['title'] && $it['title'] !== $it['label'] ) : ?>
					<p class="esp-title"><?php echo esc_html( $it['title'] ); ?><?php echo $it['recipe'] ? ' <a class="esoc-note" href="' . esc_url( get_permalink( $it['recipe'] ) ) . '" target="_blank" rel="noopener">↗</a>' : ''; ?></p>
				<?php endif; ?>
				<div class="esp-strip<?php echo count( $imgs ) > 3 ? ' is-sm' : ''; ?>">
					<?php foreach ( $imgs as $u ) : ?>
						<a href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $u ); ?>" alt="" loading="lazy"></a>
					<?php endforeach; ?>
				</div>
				<?php if ( ! empty( $it['err'] ) ) : ?>
					<p class="esoc-err">Σφάλμα: <?php echo esc_html( $it['err'] ); ?></p>
				<?php endif; ?>
				<?php foreach ( (array) ( $it['sent'] ?? array() ) as $l ) : ?>
					<?php if ( 0 === strpos( (string) $l, 'http' ) ) : ?>
						<p class="esoc-note"><a href="<?php echo esc_url( $l ); ?>" target="_blank" rel="noopener">Δείτε την ανάρτηση ↗</a></p>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<div>
				<?php
				$i = 0;
				foreach ( $it['nets'] as $net => $n ) :
					$tid = 'esp-' . $aid . '-' . $net;
					$lbl = 'fb' === $net ? 'Κείμενο Facebook' : ( 'story' === $net ? 'Σύνδεσμος για το αυτοκόλλητο «Link»' : ( 'pin' === $net ? 'Pinterest (1η γραμμή = τίτλος) · με το χέρι' : 'Λεζάντα Instagram' ) );
					if ( $i++ ) {
						echo '<details><summary>' . esc_html( $lbl ) . '</summary>';
					} else {
						echo '<label class="esoc-note" for="' . esc_attr( $tid ) . '"><b>' . esc_html( $lbl ) . '</b></label>';
					}
					?>
					<textarea id="<?php echo esc_attr( $tid ); ?>" name="text[<?php echo esc_attr( $net ); ?>]" data-max="<?php echo 'fb' === $net ? 5000 : ( 'pin' === $net ? 600 : 2200 ); ?>" <?php echo 'story' === $net ? 'style="min-height:70px"' : ''; ?>><?php echo esc_textarea( $n['text'] ); ?></textarea>
					<div class="esoc-count"></div>
					<div class="esoc-row"><button type="button" class="button" data-esoc-copy="<?php echo esc_attr( $tid ); ?>">Αντιγραφή</button>
					<?php if ( 'pin' === $net && ! empty( $n['imgs'][0] ) ) : ?>
						<a class="button" href="<?php echo esc_url( $n['imgs'][0] ); ?>" download>Λήψη εικόνας pin</a>
						<span class="esoc-note">Σύνδεσμος: <code><?php echo esc_html( $n['link'] ?? '' ); ?></code></span>
					<?php endif; ?>
					</div>
					<?php
					if ( $i > 1 ) {
						echo '</details>';
					}
				endforeach;
				?>
				<div class="esoc-row" style="margin-top:12px">
					<input type="datetime-local" name="when" aria-label="Ημέρα και ώρα" value="<?php echo esc_attr( wp_date( 'Y-m-d\TH:i', (int) $it['ts'] ) ); ?>">
					<?php if ( count( $imgs ) > 1 ) : ?>
						<a class="button" href="<?php echo esc_url( ellada_sp_zip_url( array( 'key' => $k ) ) ); ?>">Λήψη εικόνων (zip)</a>
					<?php elseif ( $imgs ) : ?>
						<a class="button" href="<?php echo esc_url( $imgs[0] ); ?>" download>Λήψη εικόνας</a>
					<?php endif; ?>
				</div>
				<div class="esoc-row" style="margin-top:8px">
					<?php
					$st = $it['status'];
					if ( in_array( $st, array( 'proposed', 'error' ), true ) ) {
						echo $form( 'approve', $tg ? '✓ Έγκριση (ανεβαίνει στην ώρα της)' : '✓ Έγκριση', $k, 'button esoc-go' ); // phpcs:ignore
					}
					if ( in_array( $st, array( 'approved', 'proposed', 'error' ), true ) ) {
						echo $form( 'done', '✓ Το ανέβασα', $k ); // phpcs:ignore
					}
					if ( $tg && in_array( $st, array( 'approved', 'scheduled', 'error' ), true ) ) {
						echo $form( 'send', 'Αποστολή τώρα', $k, 'button', 'Να ανέβει τώρα;' ); // phpcs:ignore
					}
					if ( in_array( $it['type'], array( 'recipe', 'feat', 'story', 'evergreen' ), true ) && in_array( $st, array( 'proposed', 'approved' ), true ) ) {
						echo $form( 'swap', '↻ Άλλη συνταγή', $k ); // phpcs:ignore
					}
					if ( in_array( $st, array( 'proposed', 'approved', 'scheduled', 'error' ), true ) ) {
						echo $form( 'save', 'Αποθήκευση', $k ); // phpcs:ignore
						echo $form( 'skip', 'Παράλειψη', $k, 'button-link' ); // phpcs:ignore
					}
					if ( in_array( $st, array( 'skipped', 'approved', 'scheduled' ), true ) ) {
						echo $form( 'skipped' === $st ? 'unskip' : 'unapprove', 'skipped' === $st ? 'Επαναφορά' : 'Ακύρωση έγκρισης', $k, 'button-link' ); // phpcs:ignore
					}
					?>
				</div>
			</div>
		</form>
		<?php
	}
	if ( ! $shown ) {
		echo '<p>Δεν υπάρχουν προτάσεις ακόμα. Πατήστε «Ανανέωση».</p>';
	}
}

/** Ενότητα carousel στη σελίδα μιας συνταγής (μέσα στη φόρμα του social.php). */
function ellada_sp_recipe_carousel( $id, $p, $tg ) {
	$it   = $p['carousel'] ?? array();
	$imgs = (array) ( $it['imgs'] ?? array() );
	ellada_sp_styles();
	?>
	<section class="esoc-card" style="margin-top:18px">
		<h2>Instagram · carousel <?php echo ellada_social_chip( $it ); // phpcs:ignore ?></h2>
		<?php if ( $imgs ) : ?>
			<div class="esp-strip">
				<?php foreach ( $imgs as $u ) : ?>
					<a href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $u ); ?>" alt="" loading="lazy"></a>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="esoc-note">Δεν φτιάχτηκε carousel (χρειάζονται υλικά και βήματα).</p>
		<?php endif; ?>
		<label class="screen-reader-text" for="esoc-t-carousel">Λεζάντα carousel</label>
		<textarea id="esoc-t-carousel" name="text[carousel]" data-max="2200"><?php echo esc_textarea( $it['text'] ?? '' ); ?></textarea>
		<div class="esoc-count"></div>
		<p class="esoc-note"><?php echo (int) count( $imgs ); ?> εικόνες: εξώφυλλο, υλικά, βήματα, μυστικά και «όλη η συνταγή στο site». Στο Instagram ανεβαίνουν όλες μαζί σε μία ανάρτηση.</p>
		<?php if ( ! empty( $it['err'] ) && 'error' === ( $it['status'] ?? '' ) ) : ?>
			<p class="esoc-err">Σφάλμα: <?php echo esc_html( $it['err'] ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $it['link'] ) ) : ?>
			<p class="esoc-note"><a href="<?php echo esc_url( $it['link'] ); ?>" target="_blank" rel="noopener">Δείτε την ανάρτηση ↗</a></p>
		<?php endif; ?>
		<div class="esoc-row">
			<button type="button" class="button" data-esoc-copy="esoc-t-carousel">Αντιγραφή κειμένου</button>
			<?php if ( $imgs ) : ?>
				<a class="button" href="<?php echo esc_url( ellada_sp_zip_url( array( 'recipe' => $id ) ) ); ?>">Λήψη εικόνων (zip)</a>
			<?php endif; ?>
		</div>
		<div class="esoc-row">
			<?php if ( $tg && $tg['ig'] ) : ?>
				<button class="button esoc-go" name="do" value="send" onclick="this.form.net.value='carousel'" data-esoc-confirm="Να ανέβει τώρα το carousel στο Instagram;">Αποστολή τώρα</button>
				<input type="datetime-local" name="when[carousel]" aria-label="Ώρα προγραμματισμού" min="<?php echo esc_attr( wp_date( 'Y-m-d\TH:i' ) ); ?>">
				<button class="button" name="do" value="schedule" onclick="this.form.net.value='carousel'">Προγραμματισμός</button>
				<?php if ( 'scheduled' === ( $it['status'] ?? '' ) ) : ?>
					<button class="button-link" name="do" value="unschedule" onclick="this.form.net.value='carousel'">Ακύρωση</button>
				<?php endif; ?>
			<?php else : ?>
				<button class="button" name="do" value="markdone" onclick="this.form.net.value='carousel'">✓ Το ανέβασα</button>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
