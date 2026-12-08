<?php
/**
 * Βίντεο συνταγής — μικρά κλιπ ανεβασμένα στο site (MP4/WebM).
 * Πεδίο ACF «Βίντεο» στη συνταγή → βίντεο κάτω από την Εκτέλεση (φορτώνει μόνο όταν πατηθεί ▶) + VideoObject στο schema.
 * Δεν εμφανίζεται τίποτα αν το πεδίο είναι άδειο.
 *
 * @package ellada-map
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'acf/init',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		acf_add_local_field_group(
			array(
				'key'        => 'group_ellada_video',
				'title'      => 'Βίντεο',
				'fields'     => array(
					array(
						'key'           => 'field_ellada_video',
						'label'         => 'Μικρό βίντεο',
						'name'          => 'recipe_video',
						'type'          => 'file',
						'return_format' => 'id',
						'library'       => 'all',
						'mime_types'    => 'mp4,webm',
						'max_size'      => 60,
						'instructions'  => 'MP4 ή WebM, ιδανικά 15–60 δευτερόλεπτα και έως ~30 MB. Οριζόντιο ή τετράγωνο. Εμφανίζεται κάτω από την Εκτέλεση.',
					),
					array(
						'key'          => 'field_ellada_video_caption',
						'label'        => 'Λεζάντα',
						'name'         => 'recipe_video_caption',
						'type'         => 'text',
						'maxlength'    => 120,
						'placeholder'  => 'π.χ. Έτσι τρίβουμε τη ντομάτα',
						'instructions' => 'Προαιρετικό. Μία φράση για το τι δείχνει το βίντεο.',
					),
					array(
						'key'           => 'field_ellada_video_poster',
						'label'         => 'Εικόνα πριν παίξει',
						'name'          => 'recipe_video_poster',
						'type'          => 'image',
						'return_format' => 'id',
						'preview_size'  => 'medium',
						'instructions'  => 'Προαιρετικό. Αν μείνει κενό, μπαίνει η φωτογραφία της συνταγής.',
					),
				),
				'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ellada_recipe' ) ) ),
				'position'   => 'normal',
				'menu_order' => 30,
			)
		);
	}
);

/** Στοιχεία βίντεο: [url, mime, poster, caption, id] ή null. */
function ellada_recipe_video( $id ) {
	$vid = (int) get_post_meta( $id, 'recipe_video', true );
	if ( ! $vid ) {
		return null;
	}
	$url = wp_get_attachment_url( $vid );
	if ( ! $url ) {
		return null;
	}
	$pid    = (int) get_post_meta( $id, 'recipe_video_poster', true );
	$poster = $pid ? wp_get_attachment_image_url( $pid, 'large' ) : get_the_post_thumbnail_url( $id, 'large' );
	return array(
		'id'      => $vid,
		'url'     => $url,
		'mime'    => (string) get_post_mime_type( $vid ),
		'poster'  => (string) $poster,
		'caption' => trim( (string) get_post_meta( $id, 'recipe_video_caption', true ) ),
	);
}

// Κάτω από την Εκτέλεση (μέσα στη στήλη των βημάτων).
add_filter(
	'do_shortcode_tag',
	function ( $output, $tag, $attr ) {
		if ( 'ellada_recipe_steps' !== $tag ) {
			return $output;
		}
		$id = function_exists( 'ellada_ctx_id' ) ? ellada_ctx_id( (array) $attr ) : get_the_ID();
		$v  = ellada_recipe_video( $id );
		if ( ! $v ) {
			return $output;
		}
		$label = $v['caption'] ? $v['caption'] : 'Δείτε το στο βίντεο';
		$html  = '<figure class="ellada-rvideo" id="video"><div class="ellada-rvideo__box">'
			. '<button type="button" class="ellada-rvideo__play" aria-label="Αναπαραγωγή βίντεο"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg></button>'
			. '<video controls playsinline preload="none"' . ( $v['poster'] ? ' poster="' . esc_url( $v['poster'] ) . '"' : '' ) . ' aria-label="' . esc_attr( get_the_title( $id ) . ' — βίντεο' ) . '">'
			. '<source src="' . esc_url( $v['url'] ) . '" type="' . esc_attr( $v['mime'] ? $v['mime'] : 'video/mp4' ) . '">'
			. '</video></div>'
			. '<figcaption><span class="ellada-rvideo__i" aria-hidden="true">▶</span>' . esc_html( $label ) . '</figcaption>'
			. '</figure>';
		static $js = false;
		if ( ! $js ) {
			$js    = true;
			$html .= '<script>document.addEventListener("click",function(e){var b=e.target.closest(".ellada-rvideo__play");if(!b)return;var v=b.parentNode.querySelector("video");if(v){v.play();}});document.addEventListener("play",function(e){if(e.target.closest&&e.target.closest(".ellada-rvideo"))e.target.closest(".ellada-rvideo").classList.add("is-on");},true);</script>';
		}
		return $output . $html;
	},
	100,
	3
);

// Google: VideoObject στη συνταγή.
add_filter(
	'ellada_recipe_schema',
	function ( $data, $post_id ) {
		$v = ellada_recipe_video( $post_id );
		if ( ! $v ) {
			return $data;
		}
		$data['video'] = array_filter(
			array(
				'@type'        => 'VideoObject',
				'name'         => get_the_title( $post_id ) . ( $v['caption'] ? ' — ' . $v['caption'] : '' ),
				'description'  => $v['caption'] ? $v['caption'] : (string) get_post_meta( $post_id, 'short_description', true ),
				'thumbnailUrl' => $v['poster'] ? array( $v['poster'] ) : null,
				'contentUrl'   => $v['url'],
				'uploadDate'   => get_post_time( 'c', true, $v['id'] ),
			)
		);
		return $data;
	},
	20,
	2
);

// Διάταξη στήλης βημάτων: Εκτέλεση → βίντεο → «Οι σημειώσεις μου»· «Βρήκατε κάποιο λάθος;» ανάμεσα στα Μυστικά/Παραλλαγές και την Ιστορία/Τόπο.
add_action(
	'wp_footer',
	function () {
		if ( ! is_singular( 'ellada_recipe' ) ) {
			return;
		}
		?>
		<script>
		(function () {
			var steps = document.querySelector('[data-id="recipe-steps"] .elementor-shortcode') || (document.querySelector('#ektelesi') || {}).parentNode;
			if (steps) {
				var anchor = steps.querySelector('.ellada-rvideo') || document.querySelector('#ektelesi');
				document.querySelectorAll('.ellada-notes').forEach(function (n) { if (anchor && anchor.parentNode) { anchor.parentNode.insertBefore(n, anchor.nextSibling); anchor = n; } n.classList.add('is-under-steps'); });
			}
			var tr = document.querySelector('.ellada-trust'), bento = document.querySelector('.r6-bento'), story = bento && bento.querySelector('.r6-row--story');
			// 1.47.6 (recipe_tidy): οι Πηγές και το «Βρήκατε λάθος;» πάνε στο τέλος, μετά την Ιστορία και τον Τόπο.
			if (tr && bento) { bento.insertBefore(tr, tr.classList.contains('is-tidy') ? null : (story || null)); tr.classList.add('is-in-bento'); }
		})();
		</script>
		<?php
	},
	70
);
