<?php
/**
 * Σελίδες νομού / δήμου / οικισμού v5 (1.58.0). Σχέδιο: Claude Design (καμβάς «Εξερευνήστε: όλα τα επίπεδα»).
 *   - Νομός & δήμος ΧΩΡΙΣ `guide_intro`: flag «area_v5» (προβολή ?ellada_demo=area5).
 *   - Οικισμός: δεν υπάρχουν σελίδες· προβολή στη σελίδα του δήμου με ?oikismos=<id> (noindex, canonical → δήμος),
 *     όταν είναι ανοιχτό το flag «place_v5» ή με ?ellada_demo=place5.
 * Ίδιος μηχανισμός με το region-v5.php: το [ellada_guide_hero] τυπώνει όλη τη σελίδα, body.ellada-r5 κρύβει τα υπόλοιπα.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

function ellada_a5_demo( $name ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return ! is_admin() && isset( $_GET['ellada_demo'] ) && $name === $_GET['ellada_demo'];
}

/** Ο οικισμός του ?oikismos= (γραμμή του ellada_guide_places) αν ανήκει στον δήμο της σελίδας. */
function ellada_a5_place_req( $c ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$pid = isset( $_GET['oikismos'] ) ? preg_replace( '/\D/', '', wp_unslash( $_GET['oikismos'] ) ) : '';
	if ( '' === $pid || 'municipality' !== $c['level'] ) {
		return null;
	}
	$row = ellada_guide_place( $pid );
	if ( ! $row || $row[7] !== $c['pref'] || ellada_a5_norm( $row[6] ) !== ellada_a5_norm( $c['muni'] ) ) {
		return null;
	}
	return $row;
}

function ellada_a5_place_on() {
	return ellada_a5_demo( 'place5' ) || ( function_exists( 'ellada_feature' ) && ellada_feature( 'place_v5' ) );
}

/**
 * Τι δείχνει η σελίδα: 'prefecture' | 'municipality' | 'place' | ''.
 */
function ellada_a5_mode( $id = 0 ) {
	static $cache = array();
	$id = $id ? (int) $id : (int) get_queried_object_id();
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}
	$mode = '';
	if ( $id && 'ellada_location' === get_post_type( $id ) && function_exists( 'ellada_guide_ctx' ) ) {
		$c = ellada_guide_ctx( $id );
		if ( 'municipality' === $c['level'] && ellada_a5_place_on() && ellada_a5_place_req( $c ) ) {
			$mode = 'place';
		} elseif ( in_array( $c['level'], array( 'prefecture', 'municipality' ), true ) && ! ellada_guide_has_text( $id )
			&& ( ellada_a5_demo( 'area5' ) || ( function_exists( 'ellada_feature' ) && ellada_feature( 'area_v5' ) ) ) ) {
			$mode = $c['level'];
		}
	}
	$cache[ $id ] = $mode;
	return $mode;
}

function ellada_a5_norm( $s ) {
	return mb_strtolower( preg_replace( '/[\s\-–.]/u', '', (string) $s ) );
}

function ellada_a5_fmt( $n ) {
	return number_format( (float) $n, 0, ',', '.' );
}

/* ═════════════ Γεωμετρία δήμων ανά νομό (από assets/geo/municipalities.json, cache) ═════════════ */

const ELLADA_A5_K = 100;

function ellada_a5_xy( $lon, $lat ) {
	return array( $lon * 0.7826 * ELLADA_A5_K, -$lat * ELLADA_A5_K );
}

/** @return array{munis: array<string,string>, cent: array<string,array>, box: array<string,array>} */
function ellada_a5_geo( $pref ) {
	static $mem = array();
	if ( isset( $mem[ $pref ] ) ) {
		return $mem[ $pref ];
	}
	$key = 'ellada_a5g_' . md5( $pref . '|v1' );
	$geo = get_transient( $key );
	if ( ! is_array( $geo ) ) {
		$geo  = array( 'munis' => array(), 'cent' => array(), 'box' => array() );
		$file = ELLADA_MAP_DIR . 'assets/geo/municipalities.json';
		$all  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		foreach ( (array) ( $all['features'] ?? array() ) as $f ) {
			if ( ( $f['properties']['prefecture_greek'] ?? '' ) !== $pref ) {
				continue;
			}
			$name  = ellada_a5_norm( $f['properties']['name_greek'] ?? '' );
			$g     = $f['geometry'];
			$polys = 'MultiPolygon' === $g['type'] ? $g['coordinates'] : array( $g['coordinates'] );
			$d     = '';
			$best  = array();
			$bx    = array( INF, INF, -INF, -INF );
			foreach ( $polys as $poly ) {
				foreach ( $poly as $ri => $ring ) {
					$pts = array();
					foreach ( $ring as $pt ) {
						list( $x, $y ) = ellada_a5_xy( $pt[0], $pt[1] );
						$pts[]         = sprintf( '%.1f,%.1f', $x, $y );
						$bx            = array( min( $bx[0], $x ), min( $bx[1], $y ), max( $bx[2], $x ), max( $bx[3], $y ) );
					}
					$d .= 'M' . implode( ' ', array_unique( $pts ) ) . 'Z';
					if ( 0 === $ri && count( $ring ) > count( $best ) ) {
						$best = $ring;
					}
				}
			}
			$cx = $cy = 0;
			foreach ( $best as $pt ) {
				list( $x, $y ) = ellada_a5_xy( $pt[0], $pt[1] );
				$cx           += $x;
				$cy           += $y;
			}
			$n                      = max( 1, count( $best ) );
			$geo['munis'][ $name ] = $d;
			$geo['cent'][ $name ]  = array( $cx / $n, $cy / $n );
			$geo['box'][ $name ]   = $bx;
		}
		set_transient( $key, $geo, MONTH_IN_SECONDS );
	}
	$mem[ $pref ] = $geo;
	return $geo;
}

function ellada_a5_vb( array $boxes, $pad = 0.06 ) {
	$b = array( INF, INF, -INF, -INF );
	foreach ( $boxes as $x ) {
		$b = array( min( $b[0], $x[0] ), min( $b[1], $x[1] ), max( $b[2], $x[2] ), max( $b[3], $x[3] ) );
	}
	if ( INF === $b[0] ) {
		return array( '0 0 10 10', 10 );
	}
	$w = $b[2] - $b[0];
	$h = $b[3] - $b[1];
	$p = max( $w, $h ) * $pad;
	return array( sprintf( '%.1f %.1f %.1f %.1f', $b[0] - $p, $b[1] - $p, $w + 2 * $p, $h + 2 * $p ), max( $w, $h ) );
}

/**
 * Χάρτης νομού με τους δήμους του.
 *
 * @param string $pref  Νομός.
 * @param string $hl    Δήμος σε τόνο ('' = όλοι σε τόνο).
 * @param array  $opt   links (url ανά δήμο), labels (bool), dots (γραμμές places), me (id), focus (crop στον δήμο $hl), dotlabels (n).
 */
function ellada_a5_map( $pref, $hl = '', array $opt = array() ) {
	$geo = ellada_a5_geo( $pref );
	if ( ! $geo['munis'] ) {
		return '';
	}
	$hln               = ellada_a5_norm( $hl );
	list( $vb, $size ) = ellada_a5_vb( ! empty( $opt['focus'] ) && isset( $geo['box'][ $hln ] ) ? array( $geo['box'][ $hln ] ) : $geo['box'], ! empty( $opt['focus'] ) ? 0.1 : 0.05 );
	$body              = '';
	$labels            = '';
	$titles            = $opt['titles'] ?? array();
	foreach ( $geo['munis'] as $n => $d ) {
		$on    = '' === $hln || $hln === $n;
		$path  = '<path d="' . esc_attr( $d ) . '"/>';
		$url   = $opt['links'][ $n ] ?? '';
		$title = $titles[ $n ] ?? '';
		if ( $url ) {
			$body .= sprintf( '<a href="%s" class="is-on" aria-label="%s"><title>%s</title>%s</a>', esc_url( $url ), esc_attr( $title ), esc_html( $title ), $path );
		} else {
			$body .= '<g class="' . ( $on ? 'is-on' : 'is-off' ) . '">' . $path . '</g>';
		}
		if ( ! empty( $opt['labels'] ) && $title && isset( $geo['cent'][ $n ] ) ) {
			$labels .= sprintf( '<text x="%.1f" y="%.1f">%s</text>', $geo['cent'][ $n ][0], $geo['cent'][ $n ][1], esc_html( $title ) );
		}
	}
	$dots = '';
	if ( ! empty( $opt['dots'] ) ) {
		$k    = $size / 100;
		$lab  = (int) ( $opt['dotlabels'] ?? 0 );
		$rows = $opt['dots'];
		usort( $rows, fn( $a, $b ) => (int) $b[4] <=> (int) $a[4] );
		foreach ( array_reverse( $rows ) as $r ) {
			list( $x, $y ) = ellada_a5_xy( (float) $r[10], (float) $r[9] );
			$pop           = (int) $r[4];
			$rad           = ( $pop < 300 ? 0.9 : ( $pop < 1000 ? 1.2 : ( $pop < 3000 ? 1.7 : 2.3 ) ) ) * $k;
			$me            = isset( $opt['me'] ) && (string) $opt['me'] === (string) $r[0];
			$dots         .= $me
				? sprintf( '<circle class="r5-me-halo" cx="%.1f" cy="%.1f" r="%.2f"/><circle class="r5-me" cx="%.1f" cy="%.1f" r="%.2f"/>', $x, $y, 5 * $k, $x, $y, 2.6 * $k )
				: sprintf( '<circle class="r5-dot-pl" cx="%.1f" cy="%.1f" r="%.2f"/>', $x, $y, $rad );
		}
		foreach ( array_slice( $rows, 0, $lab ) as $r ) {
			list( $x, $y ) = ellada_a5_xy( (float) $r[10], (float) $r[9] );
			$dots         .= sprintf( '<text class="r5-dot-l" x="%.1f" y="%.1f">%s</text>', $x + 3 * $k, $y + 1.4 * $k, esc_html( $r[1] ) );
		}
		if ( isset( $opt['me'] ) ) {
			foreach ( $rows as $r ) {
				if ( (string) $r[0] === (string) $opt['me'] ) {
					list( $x, $y ) = ellada_a5_xy( (float) $r[10], (float) $r[9] );
					$dots         .= sprintf( '<text class="r5-dot-l is-me" x="%.1f" y="%.1f">%s</text>', $x + 6 * $k, $y + 1.8 * $k, esc_html( $r[1] ) );
				}
			}
		}
		$dots = '<g class="r5-dots" font-size="' . esc_attr( round( 4.2 * $k, 2 ) ) . '">' . $dots . '</g>';
	}
	return sprintf(
		'<svg class="r5-map%s" viewBox="%s" %s>%s%s%s</svg>',
		! empty( $opt['links'] ) ? ' is-hero' : '',
		esc_attr( $vb ),
		! empty( $opt['links'] ) ? 'role="group" aria-label="' . esc_attr( 'Οι δήμοι: ' . ellada_guide_prefecture_title( $pref ) ) . '"' : 'aria-hidden="true"',
		$body,
		$labels ? '<g class="r5-labels" aria-hidden="true" font-size="' . esc_attr( round( $size / 30, 2 ) ) . '">' . $labels . '</g>' : '',
		$dots
	);
}

/* ═════════════ Δεδομένα ═════════════ */

/** Οι οικισμοί ενός νομού (ή δήμου). */
function ellada_a5_places( $pref, $muni = '' ) {
	static $mem = array();
	$mn  = ellada_a5_norm( $muni );
	if ( isset( $mem[ $pref . '|' . $mn ] ) ) {
		return $mem[ $pref . '|' . $mn ];
	}
	$out = array();
	foreach ( ellada_guide_places() as $r ) {
		if ( $r[7] === $pref && ( '' === $mn || ellada_a5_norm( $r[6] ) === $mn ) ) {
			$out[] = $r;
		}
	}
	usort( $out, fn( $a, $b ) => ( (int) $b[4] <=> (int) $a[4] ) ?: strcoll( $a[1], $b[1] ) );
	$mem[ $pref . '|' . $mn ] = $out;
	return $out;
}

/** Δήμοι ενός νομού: norm → [key, page id, τίτλος]. */
function ellada_a5_munis( $pref ) {
	$out = array();
	foreach ( ellada_guide_pages()['municipality'] as $k => $mid ) {
		list( $p, $m ) = explode( '|', $k ) + array( '', '' );
		if ( $p === $pref ) {
			$out[ ellada_a5_norm( $m ) ] = array( $k, $mid, preg_replace( '/^Δήμος\s+/u', '', get_the_title( $mid ) ) );
		}
	}
	uasort( $out, fn( $a, $b ) => strcoll( $a[2], $b[2] ) );
	return $out;
}

/** Συνταγές της περιοχής, αλλιώς της περιφέρειας. @return array{0:int[],1:bool} [ids, από την περιφέρεια] */
function ellada_a5_recipes( $id, $region ) {
	$mq  = function_exists( 'ellada_area_meta_query' ) ? ellada_area_meta_query( $id ) : null;
	$ids = $mq ? get_posts( array( 'post_type' => 'ellada_recipe', 'post_status' => 'publish', 'posts_per_page' => 3, 'fields' => 'ids', 'no_found_rows' => true, 'meta_query' => $mq ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	if ( $ids ) {
		return array( $ids, false );
	}
	$ids = get_posts( array( 'post_type' => 'ellada_recipe', 'post_status' => 'publish', 'posts_per_page' => 3, 'fields' => 'ids', 'no_found_rows' => true, 'meta_key' => '_ellada_region', 'meta_value' => $region ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return array( $ids, true );
}

/* ═════════════ Κοινά κομμάτια HTML ═════════════ */

function ellada_a5_crumbs( array $items ) {
	$h    = '<nav class="r5-crumbs" aria-label="Διαδρομή"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $it ) {
		$h .= '<li>' . ( $i < $last && $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : '<span aria-current="page">' . esc_html( $it[0] ) . '</span>' ) . '</li>';
	}
	return $h . '</ol></nav>';
}

function ellada_a5_hero( $id, $crumbs, $eyebrow, $title_html, $lead, $btns, $card, $foot = '' ) {
	$cover = (int) get_post_meta( $id, 'cover_image', true );
	$img   = $cover ? wp_get_attachment_image( $cover, 'full', false, array( 'class' => 'r5-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) ) : '';
	$cred  = ( $img && function_exists( 'ellada_photo_credit_text' ) ) ? ellada_photo_credit_text( $cover ) : '';
	$b     = '';
	foreach ( $btns as $x ) {
		$b .= '<a class="r5-btn ' . esc_attr( $x[2] ) . '" href="' . esc_url( $x[1] ) . '"' . ( ! empty( $x[3] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . $x[0] . '</a>';
	}
	return '<section class="r5-hero' . ( $img ? ' has-img' : ' is-petrol' ) . '">' . $img . '<div class="r5-wrap r5-hero__in"><div class="r5-hero__text">' . ellada_a5_crumbs( $crumbs )
		. '<p class="r5-eyebrow is-gold">' . $eyebrow . '</p><h1 class="r5-title">' . $title_html . '</h1><p class="r5-lead">' . esc_html( $lead ) . '</p><p class="r5-btns">' . $b . '</p></div>'
		. ( $card ? '<div class="r5-hero__map">' . $card . $foot . '</div>' : '' ) . '</div>' . ( $cred ? '<p class="r5-credit">Φωτ.: ' . $cred . '</p>' : '' ) . '</section>';
}

function ellada_a5_glance( array $facts ) {
	$facts = array_filter( $facts, 'strlen' );
	if ( ! $facts ) {
		return '';
	}
	$h = '<div class="r5-wrap r5-glance"><h2 class="screen-reader-text">Με μια ματιά</h2><dl>';
	foreach ( $facts as $k => $v ) {
		$h .= '<div><dt>' . esc_html( $k ) . '</dt><dd' . ( mb_strlen( $v ) > 11 ? ' class="is-long"' : '' ) . '>' . esc_html( $v ) . '</dd></div>';
	}
	return $h . '</dl></div>';
}

function ellada_a5_progress( $title, array $steps, $link = array() ) {
	$done = count( array_filter( $steps, fn( $s ) => $s[0] ) );
	$h    = '<section class="r5-wrap r5-sec r5-prog-sec"><div class="r5-prog"><div class="r5-prog__head"><div><p class="r5-eyebrow is-gold">Σε εξέλιξη</p><h2 class="r5-h is-light">' . esc_html( $title ) . '</h2></div>'
		. ( $link ? '<a class="r5-prog__link" href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . ' <span aria-hidden="true">→</span></a>' : '' ) . '</div><ol class="r5-steps">';
	foreach ( $steps as $s ) {
		$h .= '<li class="' . ( $s[0] ? 'is-done' : 'is-now' ) . '"><span class="r5-dot" aria-hidden="true"></span><span><strong>' . $s[1] . '</strong><span>' . $s[2] . '</span></span><span class="screen-reader-text">' . ( $s[0] ? '(έτοιμο)' : '(σε εξέλιξη)' ) . '</span></li>';
	}
	return $h . sprintf( '</ol><div class="r5-bar" role="img" aria-label="%s"><span style="width:%d%%"></span></div></div></section>', esc_attr( sprintf( '%d από %d βήματα έτοιμα', $done, count( $steps ) ) ), (int) round( 100 * $done / max( 1, count( $steps ) ) ) );
}

function ellada_a5_recipes_html( $id, $region, $send_label ) {
	list( $rids, $fallback ) = ellada_a5_recipes( $id, $region );
	$contact                 = get_page_by_path( 'epikoinonia', OBJECT, 'page' );
	$curl                    = $contact && 'publish' === $contact->post_status ? get_permalink( $contact ) : '';
	$rc                      = '';
	foreach ( $rids as $r ) {
		$thumb = get_the_post_thumbnail( $r, 'medium_large', array( 'class' => 'r5-rec__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 100vw, 380px' ) );
		if ( ! $thumb ) {
			$thumb = '<span class="r5-rec__ph" aria-hidden="true">' . ( function_exists( 'ellada_r5_map' ) ? ellada_r5_map( $region ) : '' ) . '</span>';
		}
		$tm   = (int) get_post_meta( $r, '_ellada_total_time', true );
		$df   = function_exists( 'get_field' ) ? get_field( 'difficulty', $r ) : '';
		$df   = is_array( $df ) ? ( $df['label'] ?? '' ) : '';
		$meta = array_filter( array( $tm && function_exists( 'ellada_minutes' ) ? '⏱ ' . ellada_minutes( $tm ) : '', $df ) );
		$rc  .= '<a class="r5-rec" href="' . esc_url( get_permalink( $r ) ) . '"><span class="r5-rec__top">' . $thumb . '</span><span class="r5-rec__body"><span class="r5-rec__p">' . esc_html( function_exists( 'ellada_g4_place' ) ? ellada_g4_place( $r ) : $region ) . '</span><span class="r5-rec__t">' . esc_html( get_the_title( $r ) ) . '</span>'
			. ( $meta ? '<span class="r5-rec__m">' . esc_html( implode( ' · ', $meta ) ) . '</span>' : '' ) . '</span></a>';
	}
	if ( $curl ) {
		$rc .= '<a class="r5-rec is-send" href="' . esc_url( add_query_arg( 'thema', 'syntagi', $curl ) ) . '"><span class="r5-rec__ico" aria-hidden="true">🍲</span><span class="r5-rec__t">' . esc_html( $send_label ) . '</span><span class="r5-rec__m">Της γιαγιάς, του χωριού, του πανηγυριού. Στείλτε τη μας <span aria-hidden="true">→</span></span></a>';
	}
	if ( ! $rc ) {
		return '';
	}
	return '<section class="r5-sec is-sand" id="fagito"><div class="r5-wrap"><p class="r5-eyebrow">Ταξίδι με το πιρούνι</p><h2 class="r5-h">Τι να φάτε <span class="is-terra">' . ( $fallback ? 'στην περιοχή' : 'εδώ' ) . '</span></h2>'
		. ( $fallback && $rids ? '<p class="r5-note">Δεν υπάρχει ακόμα συνταγή μόνο από εδώ· αυτές είναι από την ίδια περιφέρεια.</p>' : '' )
		. '<div class="r5-recs">' . $rc . '</div></div></section>';
}

/** Κάρτες «Δίπλα σας»: [type(img|map|all), url, title, sub, img-id|svg]. */
function ellada_a5_next( $eyebrow, $h_a, $h_b, array $items ) {
	$h = '';
	foreach ( $items as $it ) {
		list( $type, $url, $title, $sub ) = $it;
		$x                                 = $it[4] ?? '';
		if ( 'img' === $type && $x ) {
			$h .= '<a class="r5-nb" href="' . esc_url( $url ) . '">' . wp_get_attachment_image( $x, 'medium_large', false, array( 'class' => 'r5-nb__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 100vw, 390px' ) ) . '<span class="r5-nb__b"><span class="r5-nb__s">' . esc_html( $sub ) . '</span><span class="r5-nb__n">' . esc_html( $title ) . ' <span aria-hidden="true">→</span></span></span></a>';
		} elseif ( 'map' === $type ) {
			$h .= '<a class="r5-nb is-map" href="' . esc_url( $url ) . '"><span class="r5-nb__map" aria-hidden="true">' . $x . '</span><span class="r5-nb__t"><span class="r5-nb__s">' . esc_html( $sub ) . '</span><span class="r5-nb__n">' . esc_html( $title ) . ' <span aria-hidden="true">→</span></span></span></a>';
		} else {
			$h .= '<a class="r5-nb is-all" href="' . esc_url( $url ) . '"><span class="r5-nb__b"><span class="r5-nb__s">' . esc_html( $sub ) . '</span><span class="r5-nb__n">' . esc_html( $title ) . ' <span aria-hidden="true">→</span></span></span></a>';
		}
	}
	return '<section class="r5-wrap r5-sec r5-last"><p class="r5-eyebrow">' . esc_html( $eyebrow ) . '</p><h2 class="r5-h">' . esc_html( $h_a ) . ' <span>' . esc_html( $h_b ) . '</span></h2><div class="r5-nbs">' . $h . '</div></section>';
}

function ellada_a5_region_card( $region ) {
	$rid = ellada_guide_pages()['region'][ $region ] ?? 0;
	if ( ! $rid ) {
		return null;
	}
	$cov = (int) get_post_meta( $rid, 'cover_image', true );
	return $cov ? array( 'img', get_permalink( $rid ), function_exists( 'ellada_r5_short' ) ? ellada_r5_short( $region ) : $region, 'Η περιφέρεια', $cov )
		: array( 'all', get_permalink( $rid ), $region, 'Η περιφέρεια' );
}

function ellada_a5_types() {
	return array( 'c' => array( 'Πόλη', 'Πόλεις' ), 't' => array( 'Κωμόπολη', 'Κωμοπόλεις' ), 'v' => array( 'Χωριό', 'Χωριά' ), 'h' => array( 'Οικισμός', 'Μικροί οικισμοί' ) );
}

/* ═════════════ Νομός ═════════════ */

function ellada_a5_prefecture_html( $id, $c ) {
	$pref   = $c['pref'];
	$region = $c['region'];
	$pages  = ellada_guide_pages();
	$name   = ellada_guide_prefecture_title( $pref );
	$munis  = ellada_a5_munis( $pref );
	$a      = ellada_guide_areas()['prefectures'][ $pref ] ?? array();
	$pl     = ellada_a5_places( $pref );
	$ma     = ellada_guide_areas()['municipalities'] ?? array();
	$rid    = $pages['region'][ $region ] ?? 0;
	$nm     = count( $munis );
	$towns  = count( array_filter( $pl, fn( $r ) => in_array( $r[3], array( 'c', 't' ), true ) ) );

	$links  = array();
	$titles = array();
	foreach ( $munis as $n => $m ) {
		$links[ $n ]  = get_permalink( $m[1] );
		$titles[ $n ] = $m[2];
	}
	$map  = ellada_a5_map( $pref, '', array( 'links' => $links, 'titles' => $titles, 'labels' => $nm <= 8 ) );
	$card = $map ? '<p class="r5-eyebrow">' . esc_html( sprintf( 1 === $nm ? 'Ο δήμος' : 'Οι %d δήμοι · πατήστε έναν', $nm ) ) . '</p>' . $map : '';
	$foot = ( $rid && function_exists( 'ellada_r5_map' ) ) ? '<a class="r5-hero__ctx" href="' . esc_url( get_permalink( $rid ) ) . '"><span aria-hidden="true">' . ellada_r5_map( $region, $pref ) . '</span>Στην περιφέρεια: ' . esc_html( function_exists( 'ellada_r5_short' ) ? ellada_r5_short( $region ) : $region ) . ' <span aria-hidden="true">→</span></a>' : '';
	$short = function_exists( 'ellada_r5_short' ) ? ellada_r5_short( $region ) : $region;

	$html  = '<div class="r5 r5--pref">';
	$html .= ellada_a5_hero(
		$id,
		array( array( 'Εξερευνήστε', home_url( '/odigos/' ) ), array( $short, $rid ? get_permalink( $rid ) : '' ), array( $name, '' ) ),
		esc_html( sprintf( 'Νομός · %s · %d %s', $short, $nm, 1 === $nm ? 'δήμος' : 'δήμοι' ) ),
		esc_html( $name ),
		'Κάθε δήμος έχει τη σελίδα του. Ξεκινήστε από τον χάρτη και διαλέξτε πού θα πάτε.',
		array_filter( array( array( esc_html( sprintf( 1 === $nm ? 'Ο δήμος' : 'Οι %d δήμοι', $nm ) ) . ' <span aria-hidden="true">↓</span>', '#dimoi', 'is-gold' ), $pl ? array( 'Πόλεις &amp; χωριά <span aria-hidden="true">↓</span>', '#topoi', 'is-line' ) : null ) ),
		$card,
		$foot
	);
	$html .= ellada_a5_glance(
		array(
			'Έκταση'               => ! empty( $a['km2'] ) ? ellada_a5_fmt( $a['km2'] ) . ' τ.χλμ.' : '',
			'Δήμοι'                => (string) ( $a['municipalities'] ?? $nm ),
			'Οικισμοί'             => ! empty( $a['settlements'] ) ? ellada_a5_fmt( $a['settlements'] ) : '',
			'Πόλεις & κωμοπόλεις'  => $towns ? (string) $towns : '',
			'Μεγαλύτερη πόλη'      => (string) ( $a['largest'] ?? '' ),
		)
	);
	list( $rids, $fb ) = ellada_a5_recipes( $id, $region );
	$html             .= ellada_a5_progress(
		'Ο οδηγός του νομού γράφεται',
		array(
			array( true, 'Δήμοι &amp; οικισμοί', esc_html( sprintf( '%d %s, %s τόποι στον χάρτη', $nm, 1 === $nm ? 'δήμος' : 'δήμοι', ellada_a5_fmt( count( $pl ) ) ) ) ),
			array( ! $fb && $rids, 'Συνταγές από εδώ', ! $fb && $rids ? esc_html( implode( ', ', array_map( fn( $r ) => preg_split( '/\s+/u', get_the_title( $r ) )[0], $rids ) ) ) : 'Στείλτε μας την πρώτη' ),
			array( false, 'Ο οδηγός · γράφεται', 'Τι να δείτε, τι να φάτε, πότε να πάτε' ),
		),
		$rid ? array( 'Όλη η περιφέρεια', get_permalink( $rid ) ) : array()
	);

	/* Δήμοι */
	$cards = '';
	foreach ( $munis as $n => $m ) {
		$info  = $ma[ $m[0] ] ?? array();
		$tops  = array_slice( ellada_a5_places( $pref, $n ), 0, 3 );
		$chips = '';
		foreach ( $tops as $r ) {
			$chips .= '<span class="r5-chip is-static">' . esc_html( $r[1] ) . '</span>';
		}
		$meta   = array_filter( array( ! empty( $info['km2'] ) ? ellada_a5_fmt( $info['km2'] ) . ' τ.χλμ.' : '', ! empty( $info['settlements'] ) ? sprintf( '%d οικισμοί', $info['settlements'] ) : '' ) );
		$cards .= '<article class="r5-pref r5-muni"><div class="r5-pref__map is-small">' . ellada_a5_map( $pref, $n ) . '</div><span class="r5-pref__k">Δήμος</span>'
			. '<h3 class="r5-pref__name"><a class="r5-pref__link" href="' . esc_url( get_permalink( $m[1] ) ) . '">' . esc_html( $m[2] ) . '</a></h3>'
			. ( $meta ? '<span class="r5-pref__meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>' : '' )
			. ( $chips ? '<p class="r5-pref__ml">' . $chips . '</p>' : '' ) . '</article>';
	}
	$html .= '<section class="r5-wrap r5-sec" id="dimoi"><p class="r5-eyebrow">Τόπος τόπος</p><h2 class="r5-h">' . ( 1 === $nm ? 'Ο <span>δήμος</span>' : sprintf( 'Οι %d <span>δήμοι</span>', $nm ) ) . '</h2><div class="r5-prefs is-munis">' . $cards . '</div></section>';

	/* Οι μεγαλύτεροι τόποι */
	$top = array_values( array_filter( $pl, fn( $r ) => (int) $r[4] > 0 ) );
	$top = array_slice( $top, 0, 8 );
	if ( count( $top ) >= 3 ) {
		$max  = max( 1, (int) $top[0][4] );
		$ty   = ellada_a5_types();
		$rows = '';
		foreach ( $top as $i => $r ) {
			$mk    = $munis[ ellada_a5_norm( $r[6] ) ] ?? null;
			$url   = $mk ? get_permalink( $mk[1] ) : '';
			$url   = ( $url && ellada_a5_place_on() ) ? add_query_arg( array_filter( array( 'oikismos' => $r[0], 'ellada_demo' => ellada_a5_demo( 'place5' ) ? 'place5' : null ) ), $url ) : $url;
			$rows .= '<li><a href="' . esc_url( $url ) . '"><span class="r5-top__i">' . ( $i + 1 ) . '</span><span class="r5-top__n"><strong>' . esc_html( $r[1] ) . '</strong><span>' . esc_html( ( $ty[ $r[3] ][0] ?? '' ) . ( $mk ? ' · Δ. ' . $mk[2] : '' ) ) . '</span></span>'
				. '<span class="r5-top__bar" aria-hidden="true"><span style="width:' . max( 3, (int) round( 100 * (int) $r[4] / $max ) ) . '%"></span></span><span class="r5-top__p">≈ ' . esc_html( ellada_a5_fmt( $r[4] ) ) . '<span class="screen-reader-text"> κάτοικοι</span></span></a></li>';
		}
		$html .= '<section class="r5-wrap r5-sec" id="topoi"><div class="r5-head"><div><p class="r5-eyebrow">Πόλεις &amp; χωριά</p><h2 class="r5-h">Οι μεγαλύτεροι <span>τόποι</span></h2></div><span class="r5-head__note">' . esc_html( sprintf( 'κάτοικοι (απογραφή) · %s τόποι συνολικά', ellada_a5_fmt( count( $pl ) ) ) ) . '</span></div><ol class="r5-top">' . $rows . '</ol></section>';
	}

	$html .= ellada_a5_recipes_html( $id, $region, 'Έχετε μια συνταγή από εδώ;' );

	/* Δίπλα σας: η περιφέρεια, ο πιο κοντινός νομός της, οι 13 περιφέρειες */
	$items = array_filter( array( ellada_a5_region_card( $region ) ) );
	$pm    = function_exists( 'ellada_prefectures_mini' ) ? ellada_prefectures_mini() : array();
	$cen   = function ( $p ) use ( $pm ) {
		preg_match_all( '/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $pm[ $p ] ?? '', $mm );
		$n = max( 1, count( $mm[1] ) );
		return array( array_sum( array_map( 'floatval', $mm[1] ) ) / $n, array_sum( array_map( 'floatval', $mm[2] ) ) / $n );
	};
	$me    = $cen( $pref );
	$best  = '';
	$bd    = INF;
	foreach ( ellada_guide_region_prefs()[ $region ] ?? array() as $p ) {
		if ( $p === $pref || empty( $pages['prefecture'][ $p ] ) ) {
			continue;
		}
		$q = $cen( $p );
		$d = ( $q[0] - $me[0] ) ** 2 + ( $q[1] - $me[1] ) ** 2;
		if ( $d < $bd ) {
			$bd   = $d;
			$best = $p;
		}
	}
	if ( $best ) {
		$items[] = array( 'map', get_permalink( $pages['prefecture'][ $best ] ), ellada_guide_prefecture_title( $best ), 'Γειτονικός νομός', function_exists( 'ellada_r5_map' ) ? ellada_r5_map( $region, $best ) : '' );
	}
	$items[] = array( 'all', home_url( '/odigos/' ), 'Οι 13 περιφέρειες', 'Όλος ο οδηγός' );
	$html   .= ellada_a5_next( 'Συνεχίστε το ταξίδι', 'Δίπλα', 'σας', $items );
	return $html . '</div>';
}

/* ═════════════ Δήμος ═════════════ */

function ellada_a5_municipality_html( $id, $c ) {
	$pref   = $c['pref'];
	$region = $c['region'];
	$pages  = ellada_guide_pages();
	$mname  = preg_replace( '/^Δήμος\s+/u', '', get_the_title( $id ) );
	$pname  = ellada_guide_prefecture_title( $pref );
	$pid    = $pages['prefecture'][ $pref ] ?? 0;
	$rid    = $pages['region'][ $region ] ?? 0;
	$a      = ellada_guide_areas()['municipalities'][ $pref . '|' . $c['muni'] ] ?? array();
	$pl     = ellada_a5_places( $pref, $c['muni'] );
	$ty     = ellada_a5_types();
	$cnt    = array();
	foreach ( $pl as $r ) {
		$cnt[ $r[3] ] = ( $cnt[ $r[3] ] ?? 0 ) + 1;
	}
	$short = function_exists( 'ellada_r5_short' ) ? ellada_r5_short( $region ) : $region;
	$map   = ellada_a5_map( $pref, $c['muni'], array( 'focus' => true, 'dots' => $pl, 'dotlabels' => 3 ) );
	$card  = $map ? '<p class="r5-eyebrow">' . esc_html( $pl ? sprintf( '%d τόποι · ο κύκλος δείχνει το μέγεθος', count( $pl ) ) : 'Ο δήμος στον νομό' ) . '</p>' . $map : '';
	$foot  = $pid ? '<a class="r5-hero__ctx" href="' . esc_url( get_permalink( $pid ) ) . '"><span aria-hidden="true">' . ellada_a5_map( $pref, $c['muni'] ) . '</span>Στον νομό: ' . esc_html( $pname ) . ' <span aria-hidden="true">→</span></a>' : '';

	$html  = '<div class="r5 r5--muni">';
	$html .= ellada_a5_hero(
		$id,
		array( array( 'Εξερευνήστε', home_url( '/odigos/' ) ), array( $short, $rid ? get_permalink( $rid ) : '' ), array( $pname, $pid ? get_permalink( $pid ) : '' ), array( 'Δήμος ' . $mname, '' ) ),
		esc_html( 'Δήμος · Νομός ' . $pname ),
		'Δήμος <span>' . esc_html( $mname ) . '</span>',
		$pl ? 'Οι πόλεις και τα χωριά του δήμου, στον χάρτη και σε λίστα. Ο οδηγός γράφεται.' : 'Ο οδηγός του δήμου γράφεται. Δείτε πού βρίσκεται και τι υπάρχει γύρω.',
		array_filter( array( $pl ? array( esc_html( sprintf( 'Οι %d τόποι', count( $pl ) ) ) . ' <span aria-hidden="true">↓</span>', '#topoi', 'is-gold' ) : null, $pid ? array( 'Νομός ' . esc_html( $pname ), get_permalink( $pid ), 'is-line' ) : null ) ),
		$card,
		$foot
	);
	$html .= ellada_a5_glance(
		array(
			'Έκταση'            => ! empty( $a['km2'] ) ? ellada_a5_fmt( $a['km2'] ) . ' τ.χλμ.' : '',
			'Οικισμοί'          => ! empty( $a['settlements'] ) ? ellada_a5_fmt( $a['settlements'] ) : ( $pl ? (string) count( $pl ) : '' ),
			'Κωμοπόλεις'        => ! empty( $cnt['t'] ) ? (string) $cnt['t'] : '',
			'Χωριά'             => ! empty( $cnt['v'] ) ? (string) $cnt['v'] : '',
			'Μεγαλύτερος τόπος' => (string) ( $a['largest'] ?? '' ),
		)
	);
	$html .= ellada_a5_progress(
		'Ο οδηγός του δήμου γράφεται',
		array(
			array( true, 'Οι τόποι του δήμου', esc_html( $pl ? sprintf( '%d οικισμοί στον χάρτη', count( $pl ) ) : 'Ο δήμος στον χάρτη' ) ),
			array( false, 'Τι να δείτε', 'Ξέρετε την περιοχή; Γράψτε μας' ),
			array( false, 'Τι να φάτε', 'Τοπικά πιάτα και προϊόντα' ),
		),
		$pid ? array( 'Ο νομός ' . $pname, get_permalink( $pid ) ) : array()
	);

	/* Οι τόποι */
	if ( $pl ) {
		$chips = '<button type="button" class="r5-filt is-on" data-t="" aria-pressed="true">Όλοι <span>' . count( $pl ) . '</span></button>';
		$grps  = '';
		$place = ellada_a5_place_on();
		foreach ( array( 'c', 't', 'v', 'h' ) as $t ) {
			$rows = array_values( array_filter( $pl, fn( $r ) => $r[3] === $t ) );
			if ( ! $rows ) {
				continue;
			}
			$chips .= '<button type="button" class="r5-filt" data-t="' . $t . '" aria-pressed="false">' . esc_html( $ty[ $t ][1] ) . ' <span>' . count( $rows ) . '</span></button>';
			$li     = '';
			foreach ( $rows as $r ) {
				$in  = '<strong>' . esc_html( $r[1] ) . '</strong><span>' . ( (int) $r[4] ? '≈ ' . esc_html( ellada_a5_fmt( $r[4] ) ) : '—' ) . '</span>';
				$li .= '<li data-n="' . esc_attr( mb_strtolower( remove_accents( $r[1] ) ) ) . '">' . ( $place ? '<a href="' . esc_url( add_query_arg( array_filter( array( 'oikismos' => $r[0], 'ellada_demo' => ellada_a5_demo( 'place5' ) ? 'place5' : null ) ), get_permalink( $id ) ) ) . '">' . $in . '</a>' : '<span class="r5-pl">' . $in . '</span>' ) . '</li>';
			}
			$grps .= '<div class="r5-grp" data-t="' . $t . '"><h3 class="r5-grp__h">' . esc_html( $ty[ $t ][1] ) . ' <span>' . count( $rows ) . '</span></h3><ul class="r5-pls">' . $li . '</ul></div>';
		}
		$html .= '<section class="r5-wrap r5-sec" id="topoi"><p class="r5-eyebrow">Πόλεις &amp; χωριά</p><h2 class="r5-h">' . esc_html( sprintf( 'Οι %d', count( $pl ) ) ) . ' <span>τόποι</span></h2>'
			. '<div class="r5-filts" role="group" aria-label="Είδος τόπου">' . $chips . '<label class="r5-find"><span class="screen-reader-text">Βρείτε έναν τόπο</span><input type="search" placeholder="Βρείτε έναν τόπο…" autocomplete="off"></label></div>'
			. '<div class="r5-grps">' . $grps . '</div><p class="r5-empty" hidden>Δεν βρέθηκε τόπος με αυτό το όνομα.</p><p class="r5-note">Κάτοικοι κατά προσέγγιση (απογραφή)· «—» όπου δεν υπάρχει στοιχείο.</p></section>';
		$html .= '<script>(function(){var s=document.getElementById("topoi");if(!s)return;var q=s.querySelector(".r5-find input"),bs=s.querySelectorAll(".r5-filt"),t="";'
			. 'function n(x){return x.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g,"")}'
			. 'function go(){var v=n(q.value.trim()),any=0;s.querySelectorAll(".r5-grp").forEach(function(g){var k=0;g.querySelectorAll("li").forEach(function(li){var ok=(!v||li.dataset.n.indexOf(v)>-1);li.hidden=!ok;if(ok)k++});g.hidden=!k||(t&&g.dataset.t!==t);if(!g.hidden)any++});s.querySelector(".r5-empty").hidden=!!any}'
			. 'bs.forEach(function(b){b.addEventListener("click",function(){t=b.dataset.t;bs.forEach(function(x){x.classList.toggle("is-on",x===b);x.setAttribute("aria-pressed",x===b?"true":"false")});go()})});q.addEventListener("input",go)})();</script>';
	}

	$html .= ellada_a5_recipes_html( $id, $region, 'Έχετε μια συνταγή από εδώ;' );

	/* Γειτονικοί δήμοι (πιο κοντινά κέντρα) */
	$geo   = ellada_a5_geo( $pref );
	$mn    = ellada_a5_norm( $c['muni'] );
	$munis = ellada_a5_munis( $pref );
	$me    = $geo['cent'][ $mn ] ?? null;
	$near  = array();
	if ( $me ) {
		foreach ( $munis as $n => $m ) {
			if ( $n !== $mn && isset( $geo['cent'][ $n ] ) ) {
				$near[ $n ] = ( $geo['cent'][ $n ][0] - $me[0] ) ** 2 + ( $geo['cent'][ $n ][1] - $me[1] ) ** 2;
			}
		}
		asort( $near );
	}
	$items = array();
	foreach ( array_slice( array_keys( $near ), 0, 2 ) as $n ) {
		$items[] = array( 'map', get_permalink( $munis[ $n ][1] ), 'Δήμος ' . $munis[ $n ][2], 'Γειτονικός δήμος', ellada_a5_map( $pref, $n ) );
	}
	if ( $pid ) {
		$items[] = array( 'all', get_permalink( $pid ), 'Νομός ' . $pname, sprintf( 'Πίσω στον νομό · %d δήμοι', count( $munis ) ) );
	}
	$html .= ellada_a5_next( 'Συνεχίστε το ταξίδι', 'Δίπλα', 'σας', $items );
	return $html . '</div>';
}

/* ═════════════ Οικισμός (προβολή στη σελίδα του δήμου) ═════════════ */

function ellada_a5_km( $a, $b ) {
	$p1 = deg2rad( $a[0] );
	$p2 = deg2rad( $b[0] );
	$h  = sin( ( $p2 - $p1 ) / 2 ) ** 2 + cos( $p1 ) * cos( $p2 ) * sin( deg2rad( $b[1] - $a[1] ) / 2 ) ** 2;
	return 12742 * asin( sqrt( $h ) );
}

function ellada_a5_place_html( $id, $c, $row ) {
	$pref   = $c['pref'];
	$region = $c['region'];
	$pages  = ellada_guide_pages();
	$ty     = ellada_a5_types();
	$type   = $ty[ $row[3] ][0] ?? 'Τόπος';
	$mname  = preg_replace( '/^Δήμος\s+/u', '', get_the_title( $id ) );
	$pname  = ellada_guide_prefecture_title( $pref );
	$pid    = $pages['prefecture'][ $pref ] ?? 0;
	$rid    = $pages['region'][ $region ] ?? 0;
	$pl     = ellada_a5_places( $pref, $c['muni'] );
	$pop    = (int) $row[4];
	$lat    = (float) $row[9];
	$lon    = (float) $row[10];
	$gmaps  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $lat . ',' . $lon );
	$map    = ellada_a5_map( $pref, $c['muni'], array( 'focus' => true, 'dots' => $pl, 'me' => $row[0] ) );
	$card   = $map ? '<p class="r5-eyebrow">Πού βρίσκεται</p>' . $map . '<p class="r5-coords">' . esc_html( str_replace( '.', ',', sprintf( '%.3f° Β · %.3f° Α', $lat, $lon ) ) ) . '</p>' : '';
	$contact = get_page_by_path( 'epikoinonia', OBJECT, 'page' );
	$curl    = $contact && 'publish' === $contact->post_status ? get_permalink( $contact ) : '';
	$murl    = get_permalink( $id );
	$demo    = ellada_a5_demo( 'place5' ) ? array( 'ellada_demo' => 'place5' ) : array();

	$html  = '<div class="r5 r5--place">';
	$html .= ellada_a5_hero(
		$id,
		array( array( 'Εξερευνήστε', home_url( '/odigos/' ) ), array( $pname, $pid ? get_permalink( $pid ) : '' ), array( 'Δήμος ' . $mname, $murl ), array( $row[1], '' ) ),
		esc_html( $type . ' · Δήμος ' . $mname . ' · Νομός ' . $pname ),
		esc_html( $row[1] ),
		$pop ? sprintf( '%s του Δήμου %s, με περίπου %s κατοίκους. Ο οδηγός γράφεται.', $type, $mname, ellada_a5_fmt( $pop ) ) : sprintf( '%s του Δήμου %s. Ο οδηγός γράφεται.', $type, $mname ),
		array( array( 'Οδηγίες στο Google Maps <span aria-hidden="true">↗</span>', $gmaps, 'is-gold', true ), array( 'Τι είναι κοντά <span aria-hidden="true">↓</span>', '#konta', 'is-line' ) ),
		$card,
		''
	);
	$html .= ellada_a5_glance(
		array(
			'Είδος'        => $type,
			'Κάτοικοι'     => $pop ? '≈ ' . ellada_a5_fmt( $pop ) : '',
			'Δήμος'        => $mname,
			'Νομός'        => $pname,
			'Στα λατινικά' => (string) $row[2],
		)
	);
	if ( $curl ) {
		$html .= '<section class="r5-wrap r5-sec r5-prog-sec"><div class="r5-ask"><div><p class="r5-eyebrow is-gold">' . esc_html( 'Ο οδηγός για ' . ( in_array( $row[3], array( 'c', 't' ), true ) ? 'την ' : 'τον τόπο ' ) . $row[1] ) . '</p>'
			. '<h2 class="r5-h is-light">' . esc_html( 'Ξέρετε τον τόπο καλύτερα από εμάς;' ) . '</h2><p>Τι αξίζει να δει κανείς, πού να φάει, ποιο πανηγύρι να μη χάσει, τι φτιάχνουν στα σπίτια. Γράψτε μας και θα μπει στη σελίδα.</p></div>'
			. '<div class="r5-ask__btns"><a class="r5-btn is-gold" href="' . esc_url( add_query_arg( 'thema', 'topos', $curl ) ) . '">Προτείνετε κάτι από εδώ <span aria-hidden="true">→</span></a><a class="r5-btn is-line" href="' . esc_url( add_query_arg( 'thema', 'syntagi', $curl ) ) . '">Στείλτε μια συνταγή του τόπου</a></div></div></section>';
	}

	/* Κοντά */
	$near = array();
	foreach ( ellada_a5_places( $pref ) as $r ) {
		if ( (string) $r[0] !== (string) $row[0] ) {
			$near[] = array( ellada_a5_km( array( $lat, $lon ), array( (float) $r[9], (float) $r[10] ) ), $r );
		}
	}
	usort( $near, fn( $a, $b ) => $a[0] <=> $b[0] );
	$munis = ellada_a5_munis( $pref );
	$nc    = '';
	foreach ( array_slice( $near, 0, 6 ) as $n ) {
		$r    = $n[1];
		$mk   = $munis[ ellada_a5_norm( $r[6] ) ] ?? null;
		$url  = $mk ? add_query_arg( array( 'oikismos' => $r[0] ) + $demo, get_permalink( $mk[1] ) ) : '';
		$nc  .= '<a class="r5-near" href="' . esc_url( $url ) . '"><span class="r5-near__d">' . esc_html( number_format( $n[0], $n[0] < 10 ? 1 : 0, ',', '.' ) ) . '<span> χλμ.</span></span><strong>' . esc_html( $r[1] ) . '</strong><span>' . esc_html( ( $ty[ $r[3] ][0] ?? '' ) . ( (int) $r[4] ? ' · ≈ ' . ellada_a5_fmt( $r[4] ) : '' ) ) . '</span></a>';
	}
	if ( $nc ) {
		$html .= '<section class="r5-wrap r5-sec" id="konta"><p class="r5-eyebrow">Σε απόσταση αναπνοής</p><h2 class="r5-h">Κοντά <span>εδώ</span></h2><div class="r5-nears">' . $nc . '</div><p class="r5-note">Απόσταση σε ευθεία γραμμή.</p></section>';
	}
	$html .= ellada_a5_recipes_html( $id, $region, 'Έχετε μια συνταγή από εδώ;' );
	$items = array( array( 'map', $murl, 'Δήμος ' . $mname, sprintf( 'Όλοι οι %d τόποι του δήμου', count( $pl ) ), ellada_a5_map( $pref, $c['muni'] ) ) );
	if ( $pid && function_exists( 'ellada_r5_map' ) ) {
		$items[] = array( 'map', get_permalink( $pid ), 'Νομός ' . $pname, 'Ο νομός', ellada_r5_map( $region, $pref ) );
	}
	$rc = ellada_a5_region_card( $region );
	if ( $rc ) {
		$items[] = $rc;
	}
	$html .= ellada_a5_next( 'Συνεχίστε το ταξίδι', 'Γύρω', 'από εδώ', $items );
	return $html . '</div>';
}

/* ═════════════ Σύνδεση με το template 118 ═════════════ */

add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag, $attr ) {
		if ( false !== $out || ! in_array( $tag, array( 'ellada_guide_hero', 'ellada_guide_crumbs', 'ellada_location_guide', 'ellada_guide', 'ellada_cards', 'ellada_area_map' ), true ) ) {
			return $out;
		}
		$id   = function_exists( 'ellada_ctx_id' ) ? ellada_ctx_id( (array) $attr ) : get_the_ID();
		$mode = ellada_a5_mode( $id );
		if ( ! $mode ) {
			return $out;
		}
		if ( 'ellada_cards' === $tag && 'area' !== ( $attr['source'] ?? '' ) ) {
			return $out;
		}
		if ( 'ellada_guide_hero' !== $tag ) {
			return '';
		}
		ellada_front_style();
		$c = ellada_guide_ctx( $id );
		if ( 'place' === $mode ) {
			return ellada_a5_place_html( $id, $c, ellada_a5_place_req( $c ) );
		}
		return 'prefecture' === $mode ? ellada_a5_prefecture_html( $id, $c ) : ellada_a5_municipality_html( $id, $c );
	},
	8,
	3
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_singular( 'ellada_location' ) && ellada_a5_mode() ) {
			$classes[] = 'ellada-r5';
		}
		return $classes;
	}
);

/* Οικισμός: noindex, canonical στον δήμο, δικός του τίτλος. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_singular( 'ellada_location' ) && 'place' === ellada_a5_mode() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'], $robots['max-image-preview'] );
		}
		return $robots;
	},
	99
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_singular( 'ellada_location' ) && 'place' === ellada_a5_mode() ) {
			$row = ellada_a5_place_req( ellada_guide_ctx( get_queried_object_id() ) );
			if ( $row ) {
				$parts['title'] = $row[1] . ' – ' . get_the_title( get_queried_object_id() );
			}
		}
		return $parts;
	},
	99
);
