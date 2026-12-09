<?php
/**
 * «Εξερευνήστε» v4 (1.55.0) — η σελίδα /odigos/ με φωτογραφίες, πίσω από τη λειτουργία «guide_v4»
 * (προβολή ?ellada_demo=guide4). Σχέδιο: Claude Design «Εξερευνήστε v4».
 *   - Hero: ίδιος τίτλος/αναζήτηση, δεξιά 5 «καρτ-ποστάλ» με φωτογραφίες περιφερειών (κινητό: λωρίδα).
 *   - «Οι 13 περιφέρειες» σε μία ενότητα: όσες έχουν πλήρη οδηγό σε μεγάλη κάρτα (με τους νομούς τους),
 *     οι υπόλοιπες σε κάρτες με φωτογραφία, νομούς/δήμους και «N συνταγές» ή «Ο οδηγός γράφεται».
 *     Χωρίς «Ξεκινήστε από εδώ» και tabs (η Κρήτη δεν επαναλαμβάνεται).
 *   - «Τι να φάτε πού»: λωρίδα με συνταγές (φωτογραφία + τόπος).
 *   - Ήπιο κάλεσμα «Ξέρετε έναν τόπο καλύτερα από εμάς;».
 *   - 1.56.0–1: μικρός χάρτης στις κάρτες περιφερειών (τονίζει την περιφέρεια στο hover/focus).
 * Επαναφορά = κλείσιμο του flag (επιστρέφει η v2 του guide-v2.php).
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

function ellada_guide_v4() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! is_admin() && isset( $_GET['ellada_demo'] ) && 'guide4' === $_GET['ellada_demo'] ) {
		return true;
	}
	return function_exists( 'ellada_feature' ) && ellada_feature( 'guide_v4' );
}

/** Σύντομη λεζάντα για την καρτ-ποστάλ του hero. */
function ellada_g4_caption( $region ) {
	$map = array(
		'Κρήτη'         => 'Χανιά',
		'Ήπειρος'       => 'Καλογερικό',
		'Θεσσαλία'      => 'Μετέωρα',
		'Ιόνια Νησιά'   => 'Ναυάγιο',
		'Νότιο Αιγαίο'  => 'Οία',
		'Αττική'        => 'Ακρόπολη',
		'Πελοπόννησος'  => 'Μονεμβασιά',
		'Βόρειο Αιγαίο' => 'Μόλυβος',
	);
	$short = array( 'Ιόνια Νησιά' => 'Ιόνια', 'Ανατολική Μακεδονία και Θράκη' => 'Α. Μακεδονία & Θράκη' );
	return ( $short[ $region ] ?? $region ) . ( isset( $map[ $region ] ) ? ' · ' . $map[ $region ] : '' );
}

/** Τόπος συνταγής χωρίς «Νομός/Δήμος/Περιφέρεια». */
function ellada_g4_place( $id ) {
	$loc   = (int) get_post_meta( $id, 'location', true );
	$place = $loc ? get_the_title( $loc ) : ( function_exists( 'ellada_recipe_region' ) ? ellada_recipe_region( $id ) : '' );
	$place = trim( preg_replace( '/^(Περιφερειακή Ενότητα|Περιφέρεια|Νομός|Δήμος)\s+/u', '', (string) $place ) );
	return 'Ανατολική Μακεδονία και Θράκη' === $place ? 'Α. Μακεδονία & Θράκη' : $place;
}

function ellada_guide_v4_html() {
	ellada_front_style();
	$pages   = ellada_guide_pages();
	$counts  = function_exists( 'ellada_guide_place_counts' ) ? ellada_guide_place_counts() : array( 'region' => 13, 'prefecture' => 74, 'municipality' => 326 );
	$places  = count( ellada_guide_places() );
	$munis   = ellada_guide_muni_counts();
	$byreg   = ellada_guide_region_prefs();
	$contact = get_page_by_path( 'epikoinonia', OBJECT, 'page' );
	$curl    = $contact && 'publish' === $contact->post_status ? get_permalink( $contact ) : '';

	/* Δεδομένα περιφερειών */
	$regs = array();
	foreach ( $byreg as $region => $prefs ) {
		$rid           = $pages['region'][ $region ] ?? 0;
		$cover         = $rid ? (int) get_post_meta( $rid, 'cover_image', true ) : 0;
		$regs[ $region ] = array(
			'id'     => $rid,
			'full'   => ellada_guide_has_text( $rid ),
			'cover'  => $cover && wp_get_attachment_image_url( $cover, 'medium' ) ? $cover : 0,
			'prefs'  => $prefs,
			'munis'  => array_sum( array_map( fn( $p ) => $munis[ $p ] ?? 0, $prefs ) ),
			'recipes'=> function_exists( 'ellada_region_recipe_count' ) ? (int) ellada_region_recipe_count( $region ) : 0,
		);
	}
	$full = count( array_filter( $regs, fn( $r ) => $r['full'] ) );

	/* Hero */
	$hero_regs = array( 'Ήπειρος', 'Θεσσαλία', 'Ιόνια Νησιά', 'Νότιο Αιγαίο' );
	$cards     = '';
	$k         = 0;
	foreach ( $hero_regs as $r ) {
		if ( empty( $regs[ $r ]['cover'] ) ) {
			continue;
		}
		$cards .= '<figure class="g4-pc g4-pc--' . ( ++$k ) . '">' . wp_get_attachment_image( $regs[ $r ]['cover'], 'medium_large', false, array( 'alt' => '', 'loading' => 1 === $k ? 'eager' : 'lazy', 'sizes' => '(max-width: 767px) 170px, 260px' ) )
			. '<figcaption>' . esc_html( ellada_g4_caption( $r ) ) . '</figcaption></figure>';
	}

	$html  = '<div class="ellada-ghub g4">';
	$html .= '<section class="ellada-ghub__hero g4-hero"><div class="ellada-ghub__wrap g4-hero-in"><div class="g4-hero-text">';
	$html .= '<p class="ellada-ghub__eyebrow">Ταξιδιωτικός οδηγός</p><h1 class="ellada-ghub__title">Η Ελλάδα<br><strong>τόπο τόπο</strong></h1>';
	$html .= '<p class="ellada-ghub__lead">Κάθε περιφέρεια, νομός και δήμος έχει τη σελίδα του: τι να δείτε, τι να φάτε, γιατί να πάτε. Γράφουμε τον οδηγό περιοχή-περιοχή, ξεκινώντας από την Κρήτη.</p>';
	$html .= '<form class="ellada-gsearch" role="search" action="' . esc_url( home_url( '/' ) ) . '" data-endpoint="' . esc_url( rest_url( 'ellada/v1/search' ) ) . '">'
		. '<label for="ellada-gsearch-q">Πού πάτε;</label><div class="ellada-gsearch__box">'
		. '<input id="ellada-gsearch-q" type="search" name="s" autocomplete="off" placeholder="π.χ. Σφακιά, Νάξος, Μέτσοβο" aria-controls="ellada-gsearch-res">'
		. '<button type="submit" aria-label="Αναζήτηση">→</button></div><div class="ellada-gsearch__res" id="ellada-gsearch-res" aria-live="polite"></div></form>';
	$html .= sprintf(
		'<p class="g4-stats"><strong>%d</strong> περιφέρειες · <strong>%d</strong> νομοί · <strong>%d</strong> δήμοι · <strong>%s</strong> πόλεις &amp; χωριά</p>',
		$counts['region'],
		$counts['prefecture'],
		$counts['municipality'],
		esc_html( number_format( $places, 0, ',', '.' ) )
	);
	$html .= '</div>' . ( $cards ? '<div class="g4-cards" aria-hidden="true">' . $cards . '</div>' : '' ) . '</div></section>';

	/* Οι 13 περιφέρειες */
	$big   = '';
	$small = '';
	// 1.56.0–1: μικρός χάρτης σε κάθε κάρτα που τονίζει την περιφέρεια (φαίνεται στο hover/focus· σε αφή πάντα).
	$defs = '';
	if ( function_exists( 'ellada_guide_mini_svg' ) ) {
		$first = ellada_guide_mini_svg( '', '', 'g4-map' );
		if ( 0 === strpos( $first, '<svg width="0"' ) ) {
			$defs = substr( $first, 0, strpos( $first, '</svg>' ) + 6 );
		}
	}
	foreach ( $regs as $region => $r ) {
		$map = function_exists( 'ellada_guide_mini_svg' ) ? ellada_guide_mini_svg( $region, '', 'g4-map' ) : '';
		$map = $map ? '<span class="g4-mapbox" aria-hidden="true">' . $map . '</span>' : '';
		$sum = sprintf( '%d %s · %d δήμοι', count( $r['prefs'] ), 1 === count( $r['prefs'] ) ? 'νομός' : 'νομοί', $r['munis'] );
		$url = $r['id'] ? get_permalink( $r['id'] ) : '';
		$img = $r['cover'] ? wp_get_attachment_image( $r['cover'], 'medium_large', false, array( 'class' => 'g4-img', 'alt' => '', 'loading' => 'lazy', 'sizes' => $r['full'] ? '(max-width: 767px) 100vw, 600px' : '(max-width: 767px) 50vw, 290px' ) ) : '';
		if ( $r['full'] && $url ) {
			$chips = '';
			foreach ( $r['prefs'] as $p ) {
				$pid    = $pages['prefecture'][ $p ] ?? 0;
				$chips .= $pid ? '<a class="g4-chip" href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( ellada_guide_prefecture_title( $p ) ) . '</a>' : '';
			}
			$big .= '<article class="g4-card g4-big' . ( $img ? '' : ' no-img' ) . '">' . $img . $map . '<div class="g4-body">'
				. '<span class="g4-badge">Πλήρης οδηγός</span>'
				. '<h3 class="g4-name"><a class="g4-link" href="' . esc_url( $url ) . '">' . esc_html( $region ) . '</a></h3>'
				. '<p class="g4-lead">' . esc_html( ellada_guide_first_sentence( $r['id'] ) ) . '</p>'
				. '<p class="g4-meta">' . esc_html( $sum ) . ( $r['recipes'] ? ' · ' . esc_html( sprintf( 1 === $r['recipes'] ? '%d συνταγή' : '%d συνταγές', $r['recipes'] ) ) : '' ) . '</p>'
				. ( $chips ? '<div class="g4-chips">' . $chips . '<span class="g4-go" aria-hidden="true">Διαβάστε τον οδηγό →</span></div>' : '' )
				. '</div></article>';
			continue;
		}
		$pill   = $r['recipes'] ? sprintf( 1 === $r['recipes'] ? '%d συνταγή' : '%d συνταγές', $r['recipes'] ) : 'Ο οδηγός γράφεται';
		$inner  = $img . $map . '<span class="g4-pill' . ( $r['recipes'] ? '' : ' is-soon' ) . '">' . ( $r['recipes'] ? esc_html( $pill ) : '<span class="g4-pl">' . esc_html( $pill ) . '</span><span class="g4-ps">Σε εξέλιξη</span>' ) . '</span>'
			. '<span class="g4-body"><span class="g4-name">' . esc_html( $region ) . '</span><span class="g4-meta">' . esc_html( $sum ) . '</span></span>';
		$small .= $url
			? '<a class="g4-card' . ( $img ? '' : ' no-img' ) . '" href="' . esc_url( $url ) . '">' . $inner . '</a>'
			: '<div class="g4-card' . ( $img ? '' : ' no-img' ) . '">' . $inner . '</div>';
	}
	$pct   = max( 4, (int) round( 100 * $full / max( 1, count( $regs ) ) ) );
	$html .= '<section class="g4-sec"><div class="ellada-ghub__wrap"><div class="g4-head"><div><p class="ellada-ghub__eyebrow is-dark">Όλοι οι τόποι</p><h2 class="ellada-ghub__h">Οι 13 <strong>περιφέρειες</strong></h2></div>'
		. sprintf( '<div class="g4-prog"><p><strong>%d</strong> %s · <strong>%d</strong> γράφονται τώρα</p><div class="g4-bar" role="img" aria-label="%s"><span style="width:%d%%"></span></div></div>', $full, 1 === $full ? 'πλήρης οδηγός' : 'πλήρεις οδηγοί', count( $regs ) - $full, esc_attr( sprintf( '%d από %d περιφέρειες με πλήρη οδηγό', $full, count( $regs ) ) ), $pct )
		. '</div>' . $defs . '<div class="g4-grid">' . $big . $small . '</div></div></section>';

	/* Τι να φάτε πού */
	$ids    = get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	$dishes = '';
	$seen   = array();
	foreach ( $ids as $id ) {
		$place = ellada_g4_place( $id );
		if ( ! $place || isset( $seen[ $place ] ) ) {
			continue;
		}
		$seen[ $place ] = 1;
		$dishes        .= '<a class="g4-dish" href="' . esc_url( get_permalink( $id ) ) . '">' . get_the_post_thumbnail( $id, 'medium', array( 'alt' => '', 'loading' => 'lazy' ) )
			. '<span class="g4-dish__t"><span class="g4-dish__p">' . esc_html( $place ) . '</span><span class="g4-dish__n">' . esc_html( get_the_title( $id ) ) . '</span></span></a>';
		if ( count( $seen ) >= 10 ) {
			break;
		}
	}
	if ( $dishes ) {
		$html .= '<section class="g4-sec is-sand"><div class="ellada-ghub__wrap"><div class="g4-head"><div><p class="ellada-ghub__eyebrow is-dark">Ταξίδι με το πιρούνι</p><h2 class="ellada-ghub__h">Τι να φάτε <strong>πού</strong></h2></div>'
			. '<a class="g4-all" href="' . esc_url( get_post_type_archive_link( 'ellada_recipe' ) ) . '">Όλες οι συνταγές <span aria-hidden="true">→</span></a></div>'
			. '<div class="g4-dishes">' . $dishes . '</div></div></section>';
	}

	/* Ήπιο κάλεσμα */
	if ( $curl ) {
		$html .= '<section class="g4-sec is-cta"><div class="ellada-ghub__wrap"><div class="g4-cta"><div><h2>Ξέρετε έναν τόπο καλύτερα από εμάς;</h2><p>Ένα χωριό που αξίζει, μια ταβέρνα, ένας παραγωγός, ένα πανηγύρι. Γράψτε μας και θα μπει στον οδηγό.</p></div>'
			. '<a class="g4-cta__btn" href="' . esc_url( add_query_arg( 'thema', 'topos', $curl ) ) . '">Προτείνετε έναν τόπο <span aria-hidden="true">→</span></a></div></div></section>';
	}
	$html .= '</div>';

	// Αναζήτηση καθώς γράφετε (ίδια με τη v2).
	$html .= '<script>(function(){'
		. 'var f=document.querySelector(".g4 .ellada-gsearch");if(!f)return;var i=f.querySelector("input"),out=f.querySelector(".ellada-gsearch__res"),t,last="";'
		. 'function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c]})}'
		. 'function row(x){return "<li><a href=\""+esc(x.url)+"\"><strong>"+esc(x.title)+"</strong><span>"+esc(x.meta||"")+"</span></a></li>"}'
		. 'i.addEventListener("input",function(){clearTimeout(t);var q=i.value.trim();if(q.length<2){out.innerHTML="";return}t=setTimeout(function(){last=q;'
		. 'fetch(f.dataset.endpoint+"?q="+encodeURIComponent(q)).then(function(r){return r.json()}).then(function(d){if(q!==last)return;var a=(d.areas||[]).concat(d.places||[]);'
		. 'out.innerHTML=a.length?"<ul>"+a.slice(0,8).map(row).join("")+"</ul>":"<p>Δεν βρέθηκε τόπος με αυτό το όνομα.</p>"}).catch(function(){})},250)});'
		. '})();</script>';
	return $html;
}

add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag ) {
		if ( 'ellada_guide_hub2' !== $tag || false !== $out || ! ellada_guide_v4() ) {
			return $out;
		}
		return ellada_guide_v4_html();
	},
	10,
	2
);

/* Δομημένα δεδομένα για το /odigos/ (1.60.0): CollectionPage + ItemList των 13 περιφερειών + BreadcrumbList. */
add_action(
	'wp_head',
	function () {
		if ( ! is_page() || ! ellada_guide_v4() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post || false === strpos( (string) $post->post_content, '[ellada_guide_hub2' ) || ! function_exists( 'ellada_guide_pages' ) ) {
			return;
		}
		$items = array();
		$pos   = 0;
		foreach ( ellada_map_region_names() as $region ) {
			$rid = ellada_guide_pages()['region'][ $region ] ?? 0;
			if ( ! $rid ) {
				continue;
			}
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => ++$pos,
				'url'      => get_permalink( $rid ),
				'name'     => get_the_title( $rid ),
			);
		}
		$url   = get_permalink( $post );
		$graph = array(
			array(
				'@type'       => 'CollectionPage',
				'@id'         => $url . '#page',
				'url'         => $url,
				'name'        => get_the_title( $post ),
				'description' => 'Ο γαστρονομικός και ταξιδιωτικός οδηγός της Ελλάδας: 13 περιφέρειες, νομοί, δήμοι και τα πιάτα τους.',
				'inLanguage'  => 'el',
				'mainEntity'  => array(
					'@type'           => 'ItemList',
					'name'            => 'Οι 13 περιφέρειες',
					'numberOfItems'   => count( $items ),
					'itemListElement' => $items,
				),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Αρχική', 'item' => home_url( '/' ) ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => get_the_title( $post ), 'item' => $url ),
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	},
	20
);
