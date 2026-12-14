<?php
/**
 * Social Φάση 1: Pinterest, πρότυπα κειμένων, σετ hashtags, ανακύκλωση παλιών συνταγών,
 * ημερολόγιο μήνα, μέτρηση επισκέψεων από τα social (χωρίς cookies), σελίδα «link στο bio»,
 * εβδομαδιαίο email και καρτέλα Ρυθμίσεις.
 *
 * @package ellada-map
 */

defined( 'ABSPATH' ) || exit;

/* ═════════════════════ Ρυθμίσεις ═════════════════════ */

function ellada_spro_defaults() {
	return array(
		'tpl_ig'       => "{titlos} · {apo}\n\n{perigrafi}\n\n{istoria}\n\n{stoixeia}\n\n👉 Όλη η συνταγή βήμα-βήμα στο elladastopiato.gr (link στο bio)\n💾 Αποθηκεύστε τη για να τη βρίσκετε εύκολα!\n\n{hashtags}",
		'tpl_fb'       => "🍽 {titlos} {apo}\n\n{perigrafi}\n\n{istoria2}\n\n{stoixeia}\n\nΗ συνταγή βήμα-βήμα 👇\n{link}",
		'tpl_pin_t'    => '{titlos} – παραδοσιακή συνταγή {apo}',
		'tpl_pin'      => '{perigrafi} {istoria} {stoixeia_apla}. Η συνταγή βήμα-βήμα, με υλικά, μυστικά και την ιστορία της, στο Ελλάδα στο Πιάτο.',
		'tpl_ever'     => '📚 Από το αρχείο μας',
		'tags_common'  => '#ελληνικηκουζινα #παραδοσιακεςσυνταγες #συνταγες #σπιτικοφαγητο #greekfood #greekrecipes #mediterraneandiet',
		'tags_region'  => "Κρήτη: #κρητικηκουζινα #crete\nΉπειρος: #ηπειρωτικηκουζινα #epirus\nΠελοπόννησος: #πελοποννησιακηκουζινα\nΘεσσαλία: #θεσσαλικηκουζινα\nΙόνια Νησιά: #επτανησιακηκουζινα\nΒόρειο Αιγαίο: #βορειοαιγαιο\nΝότιο Αιγαίο: #κυκλαδες\nΚεντρική Μακεδονία: #μακεδονικηκουζινα\nΔυτική Μακεδονία: #μακεδονικηκουζινα\nΑνατολική Μακεδονία και Θράκη: #θρακη",
		'tags_occ'     => "xristougenna: #χριστουγεννα #χριστουγεννιατικεςσυνταγες #γιορτινοτραπεζι\nprotoxronia: #πρωτοχρονια #βασιλοπιτα\npasxa: #πασχα #πασχαλινεςσυνταγες\nsarakosti: #σαρακοστη #νηστισιμα",
		'tags_max'     => 15,
		'ever_months'  => 4,
		'email_on'     => 1,
		'email_to'     => '',
		'pin_verify'   => '',
		'link_intro'   => 'Παραδοσιακές συνταγές και τόποι της Ελλάδας. Διαλέξτε από πού θα ξεκινήσετε 👇',
	);
}

function ellada_spro_set( $k = null ) {
	$s = wp_parse_args( (array) get_option( 'ellada_social_set', array() ), ellada_spro_defaults() );
	return null === $k ? $s : ( $s[ $k ] ?? '' );
}

/** «Κλειδί: #a #b» ανά γραμμή → [κλειδί => [#a, #b]]. */
function ellada_spro_lines( $txt ) {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) $txt ) as $ln ) {
		if ( false === strpos( $ln, ':' ) ) {
			continue;
		}
		list( $k, $v ) = array_map( 'trim', explode( ':', $ln, 2 ) );
		preg_match_all( '/#[^\s#]+/u', $v, $m );
		if ( '' !== $k && $m[0] ) {
			$out[ mb_strtolower( $k ) ] = $m[0];
		}
	}
	return $out;
}

/* ═════════════════════ Hashtags & κείμενα ═════════════════════ */

function ellada_spro_hashtags( $c ) {
	$s     = ellada_spro_set();
	$reg   = ellada_spro_lines( $s['tags_region'] );
	$occ   = ellada_spro_lines( $s['tags_occ'] );
	$dish  = ellada_social_tag( $c['title'] );
	if ( mb_strlen( $dish ) > 18 ) {
		$dish = ellada_social_tag( preg_split( '/\s+/u', $c['title'] )[0] );
	}
	$t = array( '#ελλαδαστοπιατο', $dish );
	if ( $c['region'] ) {
		$t[] = ellada_social_tag( $c['region'] );
		$t   = array_merge( $t, $reg[ mb_strtolower( $c['region'] ) ] ?? array() );
	}
	$terms = wp_get_post_terms( (int) $c['id'], 'recipe_occasion' );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $tm ) {
		$t = array_merge( $t, $occ[ mb_strtolower( $tm->slug ) ] ?? ( $occ[ mb_strtolower( $tm->name ) ] ?? array() ) );
	}
	foreach ( array_merge( $c['cats'], $c['diets'] ) as $x ) {
		$t[] = ellada_social_tag( $x );
	}
	preg_match_all( '/#[^\s#]+/u', (string) $s['tags_common'], $m );
	$t   = array_merge( $t, $m[0] );
	$max = max( 3, min( 30, (int) $s['tags_max'] ) );
	return implode( ' ', array_slice( array_values( array_unique( array_filter( $t ) ) ), 0, $max ) );
}

/** Σύνδεσμος με σήμανση (UTM) για να μετράμε από πού ήρθε ο επισκέπτης. */
function ellada_spro_utm( $url, $source, $campaign, $medium = 'social' ) {
	if ( ! $url || false !== strpos( $url, 'utm_source=' ) ) {
		return $url;
	}
	return add_query_arg(
		array(
			'utm_source'   => rawurlencode( $source ),
			'utm_medium'   => rawurlencode( $medium ),
			'utm_campaign' => rawurlencode( $campaign ),
		),
		$url
	);
}

/** Συμπλήρωση προτύπου + καθάρισμα κενών γραμμών/«·» που περισσεύουν. */
function ellada_spro_fill( $tpl, array $v ) {
	$out = strtr( (string) $tpl, $v );
	$out = preg_replace( '/[ \t]*·[ \t]*$/mu', '', $out );
	$out = preg_replace( '/^[ \t]+|[ \t]+$/mu', '', $out );
	$out = preg_replace( '/[ \t]{2,}/u', ' ', $out );
	$out = preg_replace( '/\n{3,}/u', "\n\n", $out );
	$out = preg_replace( '/\s+([.,])/u', '$1', $out );
	$out = preg_replace( '/([.!;…])\.+/u', '$1', $out );
	$out = preg_replace( '/[ \t]*[–—-][ \t]*$/mu', '', $out );
	$out = preg_replace( '/^[\s.,·]+/u', '', $out );
	return trim( $out );
}

function ellada_spro_texts( $id ) {
	$s     = ellada_spro_set();
	$c     = ellada_social_ctx( $id );
	$facts = array_filter(
		array(
			$c['total'] ? '⏱ ' . ellada_social_minutes( $c['total'] ) : '',
			$c['servings'] ? '🍽 ' . $c['servings'] . ' μερίδες' : '',
			$c['diff'] ? '👩‍🍳 ' . $c['diff'] : '',
		)
	);
	$plain = array_filter(
		array(
			$c['total'] ? 'Χρόνος: ' . ellada_social_minutes( $c['total'] ) : '',
			$c['servings'] ? $c['servings'] . ' μερίδες' : '',
			$c['diff'] ? 'δυσκολία: ' . mb_strtolower( $c['diff'] ) : '',
		)
	);
	$story = ellada_social_sentences( $c['story'], 1 );
	$v     = array(
		'{titlos}'        => $c['title'],
		'{apo}'           => $c['from'] ? 'από ' . $c['from'] : '',
		'{perigrafi}'     => $c['short'],
		'{istoria}'       => $story !== $c['short'] ? $story : '',
		'{istoria2}'      => ellada_social_sentences( $c['story'], 2 ),
		'{stoixeia}'      => implode( ' · ', $facts ),
		'{stoixeia_apla}' => implode( ' · ', $plain ),
		'{hashtags}'      => ellada_social_hashtags( $c ),
	);
	$camp = 'syntagi-' . $id;
	$ig   = ellada_spro_fill( $s['tpl_ig'], $v + array( '{link}' => 'elladastopiato.gr' ) );
	$fb   = ellada_spro_fill( $s['tpl_fb'], $v + array( '{link}' => ellada_spro_utm( $c['url'], 'facebook', $camp ) ) );
	$pt   = ellada_spro_fill( $s['tpl_pin_t'], $v + array( '{link}' => '' ) );
	$pd   = ellada_spro_fill( $s['tpl_pin'], $v + array( '{link}' => '', '{hashtags}' => '' ) );
	return array(
		'ig'        => $ig,
		'story'     => "Σύνδεσμος για το αυτοκόλλητο «Link»:\n" . ellada_spro_utm( $c['url'], 'instagram', $camp . '-story' ),
		'fb'        => $fb,
		'carousel'  => function_exists( 'ellada_sp_carousel_text' ) ? ellada_sp_carousel_text( $ig ) : $ig,
		'pin'       => mb_substr( $pd, 0, 500 ),
		'pin_title' => mb_substr( $pt, 0, 100 ),
	);
}

/** Προτεινόμενοι πίνακες (boards) Pinterest για μια συνταγή. */
function ellada_spro_boards( $id ) {
	$c = ellada_social_ctx( $id );
	$b = array();
	if ( $c['region'] ) {
		$b[] = 'Συνταγές από ' . preg_replace( '/^(την|το|τη|τα|τον|τις|τους)\s+/u', '', (string) $c['from'] );
	}
	$terms = wp_get_post_terms( $id, 'recipe_occasion', array( 'fields' => 'slugs' ) );
	$occ   = array(
		'xristougenna' => 'Χριστουγεννιάτικες συνταγές',
		'protoxronia'  => 'Πρωτοχρονιάτικες συνταγές',
		'pasxa'        => 'Πασχαλινές συνταγές',
		'sarakosti'    => 'Σαρακοστιανές συνταγές',
	);
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( isset( $occ[ $t ] ) ) {
			$b[] = $occ[ $t ];
		}
	}
	foreach ( $c['diets'] as $d ) {
		if ( false !== mb_stripos( $d, 'νηστ' ) ) {
			$b[] = 'Νηστίσιμες συνταγές';
		}
	}
	foreach ( $c['cats'] as $x ) {
		$b[] = 'Ελληνικά ' . mb_strtolower( $x );
	}
	$b[] = 'Παραδοσιακές ελληνικές συνταγές';
	return array_values( array_unique( $b ) );
}

/* ═════════════════════ Εικόνα Pinterest 1000×1500 ═════════════════════ */

function ellada_spro_pin_image( $id, $force = false ) {
	if ( ! function_exists( 'imagettftext' ) || ! function_exists( 'ellada_sp_res' ) ) {
		return '';
	}
	$c    = ellada_social_ctx( $id );
	$file = $c['tid'] ? (string) get_attached_file( $c['tid'] ) : '';
	list( $dir, $url ) = ellada_sp_dir();
	$key  = substr( md5( wp_json_encode( array( $c['title'], $c['from'], $c['total'], $c['servings'], $c['diff'], $c['tid'], $file && file_exists( $file ) ? filemtime( $file ) : 0, 'pin3' ) ) ), 0, 10 );
	$name = 'pin-' . $id . '-' . $key . '.jpg';
	if ( ! $force && file_exists( $dir . $name ) ) {
		return $url . $name;
	}
	foreach ( (array) glob( $dir . 'pin-' . $id . '-*.jpg' ) as $old ) {
		@unlink( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	$res = ellada_sp_res();
	$w   = 1000;
	$h   = 1500;
	$x   = 66;
	$by  = $h - 150; // χρυσό κουμπί
	// Κείμενα από κάτω προς τα πάνω: στοιχεία → τίτλος → μικρός τίτλος· η φωτογραφία πιάνει ό,τι μένει.
	list( $size, $lines ) = ellada_social_fit( ellada_social_caps( $c['title'] ), $res['big'], 118, $w - 2 * $x, 3, 56 );
	$facts = array_filter( array( $c['total'] ? ellada_social_minutes( $c['total'] ) : '', $c['servings'] ? $c['servings'] . ' μερίδες' : '', $c['diff'] ) );
	$yf    = $by - 46;
	$ylast = $facts ? $yf - 58 : $yf - 10;
	$lh    = (int) round( $size * 1.08 );
	$yfst  = $ylast - $lh * ( count( $lines ) - 1 );
	$ye    = $yfst - $size - 28;
	$eb    = ellada_social_caps( $c['from'] ? 'Παραδοσιακή συνταγή από ' . $c['from'] : 'Παραδοσιακή συνταγή' );
	$es    = 25;
	while ( $es > 18 && ellada_sp_textw( $eb, $res['small'], $es ) > $w - 2 * $x ) {
		$es--;
	}
	if ( ellada_sp_textw( $eb, $res['small'], $es ) > $w - 2 * $x ) {
		$eb = ellada_social_caps( $c['from'] ? 'Από ' . $c['from'] : 'Συνταγή' );
	}
	$ph  = max( 700, $ye - 40 );
	$im  = imagecreatetruecolor( $w, $h );
	imagealphablending( $im, true );
	$col = ellada_sp_colors( $im );
	imagefilledrectangle( $im, 0, 0, $w, $h, $col['pet'] );
	$photo = $file && file_exists( $file ) && ellada_social_cover( $im, $file, 0, 0, $w, $ph );
	if ( ! $photo ) {
		imagefilledrectangle( $im, 0, 0, $w, $ph, $col['dark'] );
		$dot = imagecolorallocate( $im, 31, 88, 86 );
		for ( $i = 14; $i < $w; $i += 30 ) {
			for ( $j = 14; $j < $ph; $j += 30 ) {
				imagefilledellipse( $im, $i, $j, 4, 4, $dot );
			}
		}
		$mw = 720;
		if ( ! ellada_social_map( $im, $c['region'], (int) ( ( $w - $mw ) / 2 ), (int) max( 170, ( $ph - 624 ) / 2 + 40 ), $mw ) ) {
			ellada_social_png( $im, (string) get_attached_file( (int) get_option( 'site_icon' ) ), 290, 250, 420 );
		}
	}
	$fade = 240;
	for ( $i = 0; $i < $fade; $i++ ) {
		$a = (int) round( 127 * ( 1 - pow( $i / $fade, 1.6 ) ) );
		imageline( $im, 0, $ph - $fade + $i, $w, $ph - $fade + $i, imagecolorallocatealpha( $im, 23, 76, 75, $a ) );
	}
	for ( $i = 0; $i < 190; $i++ ) {
		$a = (int) round( 127 - 70 * pow( 1 - $i / 190, 1.5 ) );
		imageline( $im, 0, $i, $w, $i, imagecolorallocatealpha( $im, 10, 36, 35, $a ) );
	}
	ellada_social_png( $im, $res['logo'], $x, 56, 240 );

	imagettftext( $im, $es, 0, $x, $ye, $col['gold'], $res['small'], $eb );
	$y = $yfst;
	foreach ( $lines as $ln ) {
		imagettftext( $im, $size, 0, $x, $y, $col['crem'], $res['big'], $ln );
		$y += $lh;
	}
	if ( $facts ) {
		imagettftext( $im, 27, 0, $x, $yf, $col['soft'], $res['small'], ellada_social_caps( implode( '  ·  ', $facts ) ) );
	}
	$lbl = 'ΥΛΙΚΑ & ΒΗΜΑΤΑ ΣΤΟ ELLADASTOPIATO.GR';
	ellada_social_pill( $im, $x, $by, $w - 2 * $x, 92, $col['gold'] );
	imagettftext( $im, 27, 0, (int) ( ( $w - ellada_sp_textw( $lbl, $res['small'], 27 ) ) / 2 ), $by + 58, $col['dark'], $res['small'], $lbl );
	imagefilledrectangle( $im, 0, $h - 14, $w, $h, $col['gold'] );
	imagejpeg( $im, $dir . $name, 88 );
	imagedestroy( $im );
	return file_exists( $dir . $name ) ? $url . $name : '';
}

/** Ενότητα Pinterest στη σελίδα μιας συνταγής (μέσα στη φόρμα του social.php). */
function ellada_spro_recipe_pin( $id, $p ) {
	$it = $p['pin'] ?? array();
	?>
	<section class="esoc-card" style="margin-top:18px">
		<h2>Pinterest <?php echo ellada_social_chip( $it ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
		<div style="display:grid;grid-template-columns:minmax(0,260px) minmax(0,1fr);gap:18px;align-items:start" class="esoc-pinrow">
			<div class="esoc-mock" style="border-radius:18px">
				<?php if ( ! empty( $it['img'] ) ) : ?>
					<img src="<?php echo esc_url( $it['img'] ); ?>" alt="" loading="lazy" style="border-radius:16px">
				<?php endif; ?>
				<div class="esoc-mock__cap" style="font-weight:700" id="esoc-t-pin_title-cap"><?php echo esc_html( $it['title'] ?? '' ); ?></div>
			</div>
			<div style="display:flex;flex-direction:column;gap:10px">
				<label class="esoc-note" for="esoc-t-pin_title"><b>Τίτλος pin</b></label>
				<textarea id="esoc-t-pin_title" name="pin_title" data-max="100" style="min-height:60px"><?php echo esc_textarea( $it['title'] ?? '' ); ?></textarea>
				<div class="esoc-count"></div>
				<label class="esoc-note" for="esoc-t-pin"><b>Περιγραφή</b></label>
				<textarea id="esoc-t-pin" name="text[pin]" data-max="500" style="min-height:120px"><?php echo esc_textarea( $it['text'] ?? '' ); ?></textarea>
				<div class="esoc-count"></div>
				<p class="esoc-note"><b>Σύνδεσμος:</b> <code class="esoc-copy" data-esoc-copy=""><?php echo esc_html( $it['link'] ?? '' ); ?></code></p>
				<p class="esoc-note"><b>Προτεινόμενοι πίνακες:</b>
					<?php foreach ( ellada_spro_boards( $id ) as $b ) : ?>
						<span class="esoc-chip"><?php echo esc_html( $b ); ?></span>
					<?php endforeach; ?>
				</p>
				<p class="esoc-note">Στο Pinterest: «Δημιουργία → Pin», ανεβάστε την εικόνα, βάλτε τίτλο, περιγραφή και τον σύνδεσμο. Τα υλικά και ο χρόνος εμφανίζονται μόνα τους από τη σελίδα της συνταγής.</p>
				<div class="esoc-row">
					<button type="button" class="button" data-esoc-copy="esoc-t-pin_title">Αντιγραφή τίτλου</button>
					<button type="button" class="button" data-esoc-copy="esoc-t-pin">Αντιγραφή περιγραφής</button>
					<?php if ( ! empty( $it['img'] ) ) : ?>
						<a class="button" href="<?php echo esc_url( $it['img'] ); ?>" download>Λήψη εικόνας</a>
					<?php endif; ?>
					<button class="button" name="do" value="markdone" onclick="this.form.net.value='pin'">✓ Το ανέβασα</button>
				</div>
			</div>
		</div>
	</section>
	<?php
}

/** Στοιχεία Pinterest στο πακέτο μιας συνταγής (καλείται από το ellada_social_build). */
function ellada_spro_build_pin( $id, array $cur, array $texts, $reset, $force ) {
	if ( $reset || empty( $cur['text'] ) ) {
		$cur['text'] = $texts['pin'];
	}
	if ( $reset || empty( $cur['title'] ) ) {
		$cur['title'] = $texts['pin_title'];
	}
	$cur['img']  = ellada_spro_pin_image( $id, $force );
	$cur['link'] = ellada_spro_utm( get_permalink( $id ), 'pinterest', 'syntagi-' . $id );
	if ( empty( $cur['status'] ) ) {
		$cur['status'] = 'ready';
	}
	return $cur;
}

// Επαλήθευση του site στο Pinterest.
add_action(
	'wp_head',
	function () {
		$v = preg_replace( '/[^a-zA-Z0-9]/', '', (string) ellada_spro_set( 'pin_verify' ) );
		if ( $v ) {
			echo '<meta name="p:domain_verify" content="' . esc_attr( $v ) . '">' . "\n";
		}
	},
	2
);

/* ═════════════════════ Ανακύκλωση & σήμανση προγράμματος ═════════════════════ */

/** Πότε ανέβηκε τελευταία φορά κάθε συνταγή (πρόγραμμα + πακέτα): [id => ts]. */
function ellada_spro_last_posted() {
	$last = array();
	foreach ( ellada_sp_plan() as $it ) {
		if ( ! empty( $it['recipe'] ) && in_array( $it['status'], array( 'sent', 'approved', 'scheduled', 'proposed' ), true ) ) {
			$last[ (int) $it['recipe'] ] = max( $last[ (int) $it['recipe'] ] ?? 0, (int) $it['ts'] );
		}
	}
	$hist = (array) get_option( 'ellada_social_posted', array() );
	foreach ( $hist as $rid => $ts ) {
		$last[ (int) $rid ] = max( $last[ (int) $rid ] ?? 0, (int) $ts );
	}
	return $last;
}

/** Συνταγή «από το αρχείο»: δημοσιευμένη > 2 μήνες, όχι στα social τους τελευταίους N μήνες. */
function ellada_spro_evergreen_pick( DateTimeImmutable $d, array $avoid ) {
	$months = max( 1, (int) ellada_spro_set( 'ever_months' ) );
	$limit  = $d->getTimestamp() - $months * 30 * DAY_IN_SECONDS;
	$last   = ellada_spro_last_posted();
	$ids    = get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'date_query'     => array( array( 'before' => wp_date( 'Y-m-d', $d->getTimestamp() - 60 * DAY_IN_SECONDS ) ) ),
		)
	);
	$best   = 0;
	$score  = PHP_INT_MIN;
	foreach ( $ids as $id ) {
		if ( in_array( (int) $id, $avoid, true ) || ( $last[ (int) $id ] ?? 0 ) > $limit || ! has_post_thumbnail( $id ) ) {
			continue;
		}
		$s = - ( $last[ (int) $id ] ?? 0 ) / DAY_IN_SECONDS + ( crc32( $d->format( 'Y-m-d' ) . $id ) % 10 );
		if ( $s > $score ) {
			$score = $s;
			$best  = (int) $id;
		}
	}
	return $best;
}

/** Βάζει σήμανση (UTM) σε όλους τους συνδέσμους του site μιας ανάρτησης του προγράμματος. */
function ellada_spro_tag_item( array $it ) {
	$src  = array(
		'fb'    => 'facebook',
		'ig'    => 'instagram',
		'story' => 'instagram',
		'pin'   => 'pinterest',
	);
	$camp = ( ! empty( $it['recipe'] ) && in_array( $it['type'], array( 'feat', 'recipe', 'evergreen', 'story' ), true ) ? 'r' . (int) $it['recipe'] : $it['type'] ) . '-' . wp_date( 'Ymd', (int) $it['ts'] );
	$home = preg_quote( untrailingslashit( home_url() ), '#' );
	foreach ( (array) $it['nets'] as $net => $n ) {
		$s = $src[ $net ] ?? 'social';
		if ( ! empty( $n['link'] ) ) {
			$it['nets'][ $net ]['link'] = ellada_spro_utm( $n['link'], $s, $camp );
		}
		$it['nets'][ $net ]['text'] = preg_replace_callback(
			'#' . $home . '[^\s]*#u',
			function ( $m ) use ( $s, $camp ) {
				return ellada_spro_utm( $m[0], $s, $camp );
			},
			(string) $n['text']
		);
	}
	return $it;
}

/** Pinterest μέσα σε μια ανάρτηση του προγράμματος (συνταγή εβδομάδας / συνταγή / αρχείο). */
function ellada_spro_plan_pin( $id ) {
	$p = ellada_social_get( $id );
	if ( empty( $p['pin']['img'] ) ) {
		$p = ellada_social_build( $id );
	}
	$pin = $p['pin'] ?? array();
	if ( empty( $pin['img'] ) ) {
		return null;
	}
	return array(
		'text' => trim( ( $pin['title'] ?? '' ) . "\n\n" . ( $pin['text'] ?? '' ) ),
		'imgs' => array( $pin['img'] ),
		'link' => get_permalink( $id ),
		'mode' => 'manual',
	);
}

// Ιστορικό ανεβασμένων συνταγών (για την ανακύκλωση).
add_action(
	'updated_post_meta',
	function ( $mid, $pid, $key, $val ) {
		if ( '_ellada_social' !== $key || ! is_array( $val ) ) {
			return;
		}
		foreach ( $val as $n ) {
			if ( is_array( $n ) && 'sent' === ( $n['status'] ?? '' ) && ! empty( $n['sent'] ) ) {
				$h         = (array) get_option( 'ellada_social_posted', array() );
				$h[ $pid ] = max( (int) ( $h[ $pid ] ?? 0 ), (int) $n['sent'] );
				update_option( 'ellada_social_posted', $h, false );
			}
		}
	},
	10,
	4
);

/* ═════════════════════ Μέτρηση επισκέψεων (χωρίς cookies) ═════════════════════ */

function ellada_spro_sources() {
	return array(
		'instagram' => 'Instagram',
		'facebook'  => 'Facebook',
		'pinterest' => 'Pinterest',
		'threads'   => 'Threads',
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ellada/v1',
			'/social-hit',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$s = sanitize_key( (string) $r->get_param( 's' ) );
					$m = sanitize_key( (string) $r->get_param( 'm' ) );
					$c = substr( sanitize_key( (string) $r->get_param( 'c' ) ), 0, 64 );
					if ( ! isset( ellada_spro_sources()[ $s ] ) || ! in_array( $m, array( 'social', 'bio' ), true ) ) {
						return new WP_REST_Response( null, 204 );
					}
					$ua = strtolower( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
					if ( '' === $ua || preg_match( '/bot|crawl|spider|preview|facebookexternalhit|pinterest\/|headless/', $ua ) ) {
						return new WP_REST_Response( null, 204 );
					}
					$h   = (array) get_option( 'ellada_social_hits', array() );
					$day = wp_date( 'Y-m-d' );
					$src = 'bio' === $m ? $s . '_bio' : $s;
					$h['d'][ $day ][ $src ] = (int) ( $h['d'][ $day ][ $src ] ?? 0 ) + 1;
					if ( $c ) {
						$h['c'][ $c ][ $src ] = (int) ( $h['c'][ $c ][ $src ] ?? 0 ) + 1;
						$h['c'][ $c ]['t']    = time();
					}
					// Κράτα 400 μέρες και 400 «καμπάνιες».
					$h['d'] = array_slice( (array) $h['d'], -400, null, true );
					if ( count( (array) ( $h['c'] ?? array() ) ) > 400 ) {
						uasort( $h['c'], fn( $a, $b ) => ( $b['t'] ?? 0 ) <=> ( $a['t'] ?? 0 ) );
						$h['c'] = array_slice( $h['c'], 0, 400, true );
					}
					update_option( 'ellada_social_hits', $h, false );
					return new WP_REST_Response( null, 204 );
				},
			)
		);
	}
);

/** Μικρό script: αν η σελίδα άνοιξε από σύνδεσμο ανάρτησης, μετρά μία επίσκεψη και καθαρίζει τη διεύθυνση. */
function ellada_spro_beacon_js( $force = '' ) {
	$api = esc_url_raw( rest_url( 'ellada/v1/social-hit' ) );
	return '(function(){try{var q=new URLSearchParams(location.search),f=' . wp_json_encode( $force ) . ',s=f?"instagram":q.get("utm_source"),m=f?"bio":q.get("utm_medium"),c=f||q.get("utm_campaign")||"";'
		. 'if(!s||(m!=="social"&&m!=="bio"))return;var k="esh:"+location.pathname+s+m+c;if(!sessionStorage.getItem(k)){sessionStorage.setItem(k,"1");var d=new FormData();d.append("s",s);d.append("m",m);d.append("c",c);navigator.sendBeacon(' . wp_json_encode( $api ) . ',d);}'
		. 'if(!f&&history.replaceState){["utm_source","utm_medium","utm_campaign"].forEach(function(x){q.delete(x)});var n=q.toString();history.replaceState(history.state,"",location.pathname+(n?"?"+n:"")+location.hash);}}catch(e){}})();';
}

add_action(
	'wp_footer',
	function () {
		if ( is_admin() || is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
			return; // οι δικές μας επισκέψεις δεν μετρούν
		}
		echo '<script>' . ellada_spro_beacon_js() . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	99
);

/** Από τον κωδικό καμπάνιας → τίτλος για τα στατιστικά. */
function ellada_spro_camp_label( $c ) {
	if ( preg_match( '/^(?:syntagi-|r)(\d+)/', $c, $m ) && get_post( (int) $m[1] ) ) {
		$t = get_the_title( (int) $m[1] );
		if ( preg_match( '/-(\d{8})$/', $c, $d ) ) {
			$t .= ' · ανάρτηση ' . (int) substr( $d[1], 6, 2 ) . '/' . (int) substr( $d[1], 4, 2 );
		} elseif ( false !== strpos( $c, 'story' ) ) {
			$t .= ' · story';
		}
		return $t;
	}
	$map = array(
		'link'      => 'Σελίδα «link στο bio»',
		'link-view' => 'Άνοιγμα της σελίδας «link στο bio»',
	);
	if ( isset( $map[ $c ] ) ) {
		return $map[ $c ];
	}
	if ( preg_match( '/^(feast|fasting|produce|evergreen)-(\d{8})$/', $c, $m ) ) {
		$tp = ellada_sp_types();
		return $tp[ $m[1] ][0] . ' · ' . (int) substr( $m[2], 6, 2 ) . '/' . (int) substr( $m[2], 4, 2 );
	}
	return $c;
}

/* ═════════════════════ Σελίδα «link στο bio» (/link/) ═════════════════════ */

function ellada_spro_link_on() {
	if ( function_exists( 'ellada_feature' ) && ellada_feature( 'social_link' ) ) {
		return true;
	}
	return isset( $_GET['ellada_demo'] ) && 'link' === $_GET['ellada_demo']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function ellada_spro_link_url() {
	return home_url( '/link/' );
}

add_action(
	'template_redirect',
	function () {
		$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( ( $base ? $base . '/link' : 'link' ) !== $path || ! ellada_spro_link_on() ) {
			return;
		}
		status_header( 200 );
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'ellada link page' );
		echo ellada_spro_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	},
	1
);

/** Οι συνταγές που φαίνονται στη σελίδα: πρώτα όσες ανέβηκαν πρόσφατα, μετά οι νεότερες με φωτογραφία. */
function ellada_spro_link_recipes( $n = 9 ) {
	$ids  = array();
	$plan = ellada_sp_plan();
	uasort( $plan, fn( $a, $b ) => $b['ts'] <=> $a['ts'] );
	foreach ( $plan as $it ) {
		if ( ! empty( $it['recipe'] ) && in_array( $it['status'], array( 'sent', 'approved', 'scheduled' ), true ) && $it['ts'] <= time() + HOUR_IN_SECONDS ) {
			$ids[] = (int) $it['recipe'];
		}
	}
	$more = get_posts(
		array(
			'post_type'      => 'ellada_recipe',
			'post_status'    => 'publish',
			'posts_per_page' => 40,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	$ids  = array_values( array_unique( array_merge( $ids, $more ) ) );
	return array_slice( array_filter( $ids, fn( $i ) => 'publish' === get_post_status( $i ) && has_post_thumbnail( $i ) ), 0, $n );
}

function ellada_spro_link_html() {
	$u     = fn( $url, $c = 'link' ) => ellada_spro_utm( $url, 'instagram', $c, 'bio' );
	$logo  = wp_get_attachment_image_url( 667, 'full' );
	$icon  = get_site_icon_url( 192 );
	$intro = (string) ellada_spro_set( 'link_intro' );
	$feat  = function_exists( 'ellada_feat_auto_id' ) && function_exists( 'ellada_feature' ) && ellada_feature( 'feat_v2' ) ? (int) ellada_feat_auto_id() : 0;
	$btns  = array();
	if ( $feat && 'publish' === get_post_status( $feat ) ) {
		$btns[] = array( '⭐ Η συνταγή της εβδομάδας', get_the_title( $feat ), get_permalink( $feat ), get_the_post_thumbnail_url( $feat, 'thumbnail' ) );
	}
	if ( 'publish' === get_post_status( 197 ) && ( (int) wp_date( 'n' ) === 12 || (int) wp_date( 'n' ) === 1 && (int) wp_date( 'j' ) <= 7 ) ) {
		$btns[] = array( '🎄 Αφιέρωμα', get_the_title( 197 ), get_permalink( 197 ), '' );
	}
	$btns[] = array( '🍽 Όλες οι συνταγές', 'Ανά περιφέρεια, κατηγορία και εποχή', get_post_type_archive_link( 'ellada_recipe' ), '' );
	$eth    = get_page_by_path( 'ethima' );
	if ( $eth && 'publish' === $eth->post_status ) {
		$btns[] = array( '✦ Ήθη & έθιμα', 'Οι γιορτές και τα τραπέζια τους', get_permalink( $eth ), '' );
	}
	$odg = get_page_by_path( 'odigos' );
	if ( $odg && 'publish' === $odg->post_status ) {
		$btns[] = array( '🗺 Εξερευνήστε την Ελλάδα', 'Ο γαστρονομικός οδηγός μας', get_permalink( $odg ), '' );
	}
	$con = get_page_by_path( 'epikoinonia' );
	$btns[] = array( '✉️ Στείλτε μας τη συνταγή σας', 'Από τον τόπο και την οικογένειά σας', add_query_arg( 'thema', 'syntagi', $con ? get_permalink( $con ) : home_url( '/' ) ), '' );
	$grid   = ellada_spro_link_recipes( 9 );
	ob_start();
	?><!doctype html>
<html lang="el">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,follow">
<title>Ελλάδα στο Πιάτο · Σύνδεσμοι</title>
<?php if ( $icon ) : ?><link rel="icon" href="<?php echo esc_url( $icon ); ?>"><?php endif; ?>
<style>
:root{--p:#174C4B;--d:#123C3B;--g:#D29A48;--c:#F6F2E9;--i:#343B39;--m:#58615E;--l:#E7E2D5}
*{box-sizing:border-box}html,body{margin:0}
body{background:var(--c);color:var(--i);font:16px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
a{color:inherit}
.l-wrap{max-width:520px;margin:0 auto;padding:0 16px 40px}
.l-head{background:var(--p);color:var(--c);border-radius:0 0 28px 28px;padding:28px 22px 26px;text-align:center;margin:0 -16px 20px;box-shadow:0 14px 30px -18px rgba(18,60,59,.7)}
.l-head img{max-width:200px;height:auto;display:block;margin:0 auto 14px}
.l-head h1{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
.l-head p{margin:0;color:#DCE6E2;font-size:15px}
.l-btns{display:flex;flex-direction:column;gap:10px;margin:0;padding:0;list-style:none}
.l-btn{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--l);border-radius:18px;padding:14px 16px;text-decoration:none;box-shadow:0 6px 18px -14px rgba(18,60,59,.6);transition:transform .15s}
.l-btn:hover,.l-btn:focus-visible{transform:translateY(-2px);border-color:var(--g)}
.l-btn:focus-visible{outline:3px solid var(--g);outline-offset:2px}
.l-btn b{display:block;color:var(--p);font-size:16.5px}
.l-btn span{display:block;color:var(--m);font-size:14px}
.l-btn img{width:56px;height:56px;border-radius:12px;object-fit:cover;flex:0 0 auto}
.l-btn.is-feat{background:var(--d);border-color:var(--d)}
.l-btn.is-feat b{color:var(--g)}.l-btn.is-feat span{color:var(--c)}
.l-h2{font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#A8461A;margin:28px 0 10px;font-weight:800}
.l-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:0;padding:0;list-style:none}
.l-grid a{position:relative;display:block;aspect-ratio:1;border-radius:10px;overflow:hidden;background:var(--p)}
.l-grid img{width:100%;height:100%;object-fit:cover;display:block}
.l-grid span{position:absolute;inset:auto 0 0 0;padding:18px 6px 6px;font-size:11.5px;font-weight:700;color:#fff;line-height:1.2;background:linear-gradient(transparent,rgba(10,36,35,.85))}
.l-foot{margin-top:28px;text-align:center;color:var(--m);font-size:13px}
.l-foot a{color:var(--p)}
@media (prefers-reduced-motion:reduce){.l-btn{transition:none}}
</style>
</head>
<body>
<main class="l-wrap">
	<header class="l-head">
		<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="Ελλάδα στο Πιάτο" width="335" height="109"><?php endif; ?>
		<h1>Ελλάδα στο Πιάτο</h1>
		<p><?php echo esc_html( $intro ); ?></p>
	</header>
	<ul class="l-btns">
		<?php foreach ( $btns as $i => $b ) : ?>
			<li><a class="l-btn<?php echo 0 === $i && $feat ? ' is-feat' : ''; ?>" href="<?php echo esc_url( $u( $b[2] ) ); ?>">
				<?php if ( $b[3] ) : ?><img src="<?php echo esc_url( $b[3] ); ?>" alt="" width="56" height="56"><?php endif; ?>
				<div><b><?php echo esc_html( $b[0] ); ?></b><span><?php echo esc_html( $b[1] ); ?></span></div>
			</a></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $grid ) : ?>
		<h2 class="l-h2">Από τις αναρτήσεις μας</h2>
		<ul class="l-grid">
			<?php foreach ( $grid as $id ) : ?>
				<li><a href="<?php echo esc_url( $u( get_permalink( $id ), 'link-r' . $id ) ); ?>"><img src="<?php echo esc_url( (string) get_the_post_thumbnail_url( $id, 'medium' ) ); ?>" alt="" loading="lazy"><span><?php echo esc_html( get_the_title( $id ) ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<p class="l-foot"><a href="<?php echo esc_url( $u( home_url( '/' ) ) ); ?>">elladastopiato.gr</a> · © <?php echo esc_html( wp_date( 'Y' ) ); ?> Ελλάδα στο Πιάτο</p>
</main>
<?php if ( ! ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) ) : ?>
<script><?php echo ellada_spro_beacon_js( 'link-view' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
<?php endif; ?>
</body>
</html>
	<?php
	return ob_get_clean();
}

/* ═════════════════════ Εβδομαδιαίο email ═════════════════════ */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'ellada_spro_weekly' ) ) {
			$d = new DateTimeImmutable( 'monday this week 08:40', wp_timezone() );
			if ( $d->getTimestamp() < time() ) {
				$d = $d->modify( '+7 days' );
			}
			wp_schedule_event( $d->getTimestamp(), 'weekly', 'ellada_spro_weekly' );
		}
	}
);

/** Σύνοψη επισκέψεων: [πηγή => αριθμός] για τις τελευταίες $days μέρες. */
function ellada_spro_hits_sum( $days ) {
	$h   = (array) get_option( 'ellada_social_hits', array() );
	$min = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
	$out = array();
	foreach ( (array) ( $h['d'] ?? array() ) as $d => $row ) {
		if ( $d >= $min ) {
			foreach ( $row as $s => $n ) {
				$out[ $s ] = ( $out[ $s ] ?? 0 ) + (int) $n;
			}
		}
	}
	return $out;
}

function ellada_spro_src_label( $s ) {
	$l = ellada_spro_sources();
	if ( '_bio' === substr( $s, -4 ) ) {
		return ( $l[ substr( $s, 0, -4 ) ] ?? $s ) . ' (bio)';
	}
	return $l[ $s ] ?? $s;
}

function ellada_spro_weekly_mail( $force = false ) {
	$s = ellada_spro_set();
	if ( ! $force && empty( $s['email_on'] ) ) {
		return false;
	}
	$to = is_email( $s['email_to'] ) ? $s['email_to'] : get_option( 'admin_email' );
	ellada_sp_refresh( 21 );
	set_transient( 'ellada_sp_fresh', 1, 6 * HOUR_IN_SECONDS );
	$days  = ellada_sp_days();
	$lines = array();
	$wait  = 0;
	$now   = time();
	foreach ( ellada_sp_plan() as $it ) {
		if ( $it['ts'] < strtotime( 'today', $now ) || $it['ts'] > $now + 7 * DAY_IN_SECONDS || 'skipped' === $it['status'] ) {
			continue;
		}
		$st = array(
			'proposed'  => 'περιμένει έγκριση',
			'approved'  => 'εγκρίθηκε — ανεβάστε τη με το χέρι',
			'scheduled' => 'θα ανέβει αυτόματα',
			'sent'      => 'ανέβηκε',
			'error'     => 'σφάλμα',
		);
		if ( 'proposed' === $it['status'] ) {
			$wait++;
		}
		$lines[] = '• ' . $days[ (int) wp_date( 'N', $it['ts'] ) ] . ' ' . wp_date( 'j/n H:i', $it['ts'] ) . ' — ' . $it['label'] . ( $it['title'] && $it['title'] !== $it['label'] ? ': ' . $it['title'] : '' ) . ' (' . ( $st[ $it['status'] ] ?? $it['status'] ) . ')';
	}
	$hits = ellada_spro_hits_sum( 7 );
	$hl   = array();
	foreach ( $hits as $k => $n ) {
		$hl[] = ellada_spro_src_label( $k ) . ': ' . $n;
	}
	$body = "Καλημέρα!\n\nΟι αναρτήσεις της εβδομάδας για το Ελλάδα στο Πιάτο:\n\n"
		. ( $lines ? implode( "\n", $lines ) : 'Δεν υπάρχουν αναρτήσεις στο πρόγραμμα αυτή την εβδομάδα.' )
		. "\n\n" . ( $wait ? 'Περιμένουν έγκριση: ' . $wait . ".\n" : '' )
		. 'Άνοιγμα του προγράμματος: ' . admin_url( 'admin.php?page=ellada-social&tab=programma' ) . "\n\n"
		. 'Επισκέψεις από τα social τις τελευταίες 7 μέρες: ' . ( $hl ? implode( ' · ', $hl ) : 'καμία ακόμα' ) . "\n\n"
		. "— Το Social του elladastopiato.gr\n(Το email αυτό το κλείνετε από Social → Ρυθμίσεις.)";
	$subj = 'Social: ' . ( $wait ? $wait . ' αναρτήσεις περιμένουν έγκριση' : 'το πρόγραμμα της εβδομάδας' );
	return wp_mail( $to, $subj, $body );
}
add_action( 'ellada_spro_weekly', 'ellada_spro_weekly_mail' );

/* ═════════════════════ Αποθήκευση ρυθμίσεων ═════════════════════ */

add_action(
	'admin_post_ellada_social_set',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Δεν επιτρέπεται.' );
		}
		check_admin_referer( 'ellada_social_set' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$do  = sanitize_key( $_POST['do'] ?? 'save' );
		$url = admin_url( 'admin.php?page=ellada-social&tab=rythmiseis' );
		$msg = '';
		if ( 'save' === $do || 'rebuild' === $do ) {
			$def = ellada_spro_defaults();
			$new = array();
			foreach ( array( 'tpl_ig', 'tpl_fb', 'tpl_pin_t', 'tpl_pin', 'tpl_ever', 'tags_common', 'tags_region', 'tags_occ', 'link_intro' ) as $k ) {
				$v         = trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
				$new[ $k ] = '' === $v ? $def[ $k ] : $v;
			}
			$new['tags_max']    = max( 3, min( 30, (int) ( $_POST['tags_max'] ?? 15 ) ) );
			$new['ever_months'] = max( 1, min( 24, (int) ( $_POST['ever_months'] ?? 4 ) ) );
			$new['email_on']    = empty( $_POST['email_on'] ) ? 0 : 1;
			$new['email_to']    = sanitize_email( wp_unslash( $_POST['email_to'] ?? '' ) );
			$new['pin_verify']  = preg_replace( '/[^a-zA-Z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['pin_verify'] ?? '' ) ) );
			update_option( 'ellada_social_set', $new, false );
			$msg = 'Οι ρυθμίσεις αποθηκεύτηκαν.';
			if ( 'rebuild' === $do ) {
				$n   = 0;
				$ids = get_posts( array( 'post_type' => 'ellada_recipe', 'post_status' => 'publish', 'numberposts' => 200, 'fields' => 'ids' ) );
				foreach ( $ids as $id ) {
					$p = ellada_social_get( $id );
					if ( $p ) {
						ellada_social_build( $id, true, false );
						$n++;
					}
				}
				$msg .= ' Τα κείμενα ξαναγράφτηκαν σε ' . $n . ' συνταγές.';
			}
			if ( $new['pin_verify'] ) {
				do_action( 'litespeed_purge_all' );
			}
		} elseif ( 'testmail' === $do ) {
			$msg = ellada_spro_weekly_mail( true ) ? 'Στάλθηκε δοκιμαστικό email.' : 'Το email δεν στάλθηκε.';
		}
		// phpcs:enable
		wp_safe_redirect( add_query_arg( 'esm', rawurlencode( $msg ), $url ) );
		exit;
	}
);

/* ═════════════════════ Καρτέλες ═════════════════════ */

function ellada_spro_styles() {
	?>
	<style>
		.esoc .esc-cal{width:100%;border-collapse:separate;border-spacing:6px;table-layout:fixed}
		.esoc .esc-cal th{font-size:12px;color:var(--m);font-weight:700;text-align:left;padding:0 6px}
		.esoc .esc-cal td{background:#fff;border:1px solid var(--l);border-radius:12px;vertical-align:top;height:112px;padding:6px}
		.esoc .esc-cal td.is-out{background:transparent;border-style:dashed;opacity:.55}
		.esoc .esc-cal td.is-today{border-color:var(--g);box-shadow:0 0 0 2px rgba(210,154,72,.3)}
		.esoc .esc-cal .esc-d{font-weight:800;color:var(--p);font-size:13px;display:block;margin-bottom:4px}
		.esoc .esc-ev{display:block;font-size:11.5px;line-height:1.25;padding:4px 6px;border-radius:8px;margin-bottom:4px;text-decoration:none;background:#EEF0E2;color:#4F5530;border-left:3px solid #A8AD78;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
		.esoc .esc-ev.is-scheduled,.esoc .esc-ev.is-approved{background:#E3EEF0;color:var(--p);border-left-color:var(--p)}
		.esoc .esc-ev.is-sent{background:#E3F1E7;color:#2F7A4A;border-left-color:#2F7A4A}
		.esoc .esc-ev.is-error{background:#FBE7E2;color:#A8461A;border-left-color:#A8461A}
		.esoc .esc-ev.is-skipped{opacity:.5;text-decoration:line-through}
		.esoc .esc-net{display:inline-block;font-weight:800;font-size:10px;padding:0 4px;border-radius:4px;background:rgba(23,76,75,.12);margin-right:3px}
		.esoc .esc-nav{display:flex;justify-content:space-between;align-items:center;margin:4px 0 8px}
		.esoc .esc-nav h2{margin:0;color:var(--p);font-size:20px}
		.esoc .esc-legend{display:flex;flex-wrap:wrap;gap:10px;font-size:12px;color:var(--m);margin:8px 0 0}
		@media(max-width:900px){.esoc .esc-cal td{height:auto}.esoc .esc-ev{white-space:normal}}
		.esoc .est-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px}
		.esoc .est-card{background:#fff;border:1px solid var(--l);border-radius:16px;padding:14px 16px}
		.esoc .est-card b{display:block;font-size:28px;color:var(--p);line-height:1.1}
		.esoc .est-card span{color:var(--m);font-size:12.5px}
		.esoc .est-bars{display:flex;align-items:flex-end;gap:3px;height:120px;background:#fff;border:1px solid var(--l);border-radius:16px;padding:12px}
		.esoc .est-bars i{flex:1;background:var(--p);border-radius:4px 4px 0 0;min-height:2px;display:block}
		.esoc .est-bars i.is-zero{background:var(--l)}
		.esoc table.est-tab{width:100%;border-collapse:collapse;background:#fff;border:1px solid var(--l);border-radius:16px;overflow:hidden}
		.esoc table.est-tab th,.esoc table.est-tab td{padding:9px 12px;text-align:left;border-bottom:1px solid var(--l);font-size:13px}
		.esoc table.est-tab th{background:var(--c);color:var(--p)}
		.esoc .esr-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
		@media(max-width:1100px){.esoc .esr-grid{grid-template-columns:1fr}}
		.esoc .esr-grid textarea{min-height:140px;font-family:ui-monospace,Menlo,monospace;font-size:12.5px}
		.esoc .esr-ph code{cursor:default;margin:2px 4px 2px 0;display:inline-block}
		@media(max-width:782px){.esoc .esoc-pinrow{grid-template-columns:1fr!important}}
	</style>
	<?php
}

/** Όλα τα γεγονότα ενός μήνα: [Y-m-d => [[ts, label, status, nets, url]]]. */
function ellada_spro_month_events( $y, $m ) {
	$tz    = wp_timezone();
	$start = ( new DateTimeImmutable( sprintf( '%04d-%02d-01', $y, $m ), $tz ) )->getTimestamp();
	$end   = ( new DateTimeImmutable( sprintf( '%04d-%02d-01', $y, $m ), $tz ) )->modify( '+1 month' )->getTimestamp();
	$ev    = array();
	$short = array(
		'ig'       => 'IG',
		'story'    => 'ST',
		'fb'       => 'FB',
		'pin'      => 'PIN',
		'carousel' => 'IG',
	);
	foreach ( ellada_sp_plan() as $k => $it ) {
		if ( $it['ts'] < $start || $it['ts'] >= $end ) {
			continue;
		}
		$nets = array();
		foreach ( array_keys( (array) $it['nets'] ) as $n ) {
			$nets[] = $short[ $n ] ?? strtoupper( $n );
		}
		$ev[ wp_date( 'Y-m-d', $it['ts'] ) ][] = array( $it['ts'], $it['label'] . ( $it['title'] && $it['title'] !== $it['label'] ? ': ' . $it['title'] : '' ), $it['status'], array_unique( $nets ), admin_url( 'admin.php?page=ellada-social&tab=programma' ) . '#' . str_replace( ':', '-', $k ) );
	}
	$ids = get_posts(
		array(
			'post_type'   => 'ellada_recipe',
			'post_status' => 'publish',
			'numberposts' => 200,
			'fields'      => 'ids',
			'meta_key'    => '_ellada_social', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	foreach ( $ids as $id ) {
		foreach ( ellada_social_get( $id ) as $n => $x ) {
			if ( ! is_array( $x ) ) {
				continue;
			}
			$ts = 'scheduled' === ( $x['status'] ?? '' ) ? (int) ( $x['at'] ?? 0 ) : ( 'sent' === ( $x['status'] ?? '' ) ? (int) ( $x['sent'] ?? 0 ) : 0 );
			if ( $ts >= $start && $ts < $end ) {
				$ev[ wp_date( 'Y-m-d', $ts ) ][] = array( $ts, get_the_title( $id ), $x['status'], array( $short[ $n ] ?? strtoupper( $n ) ), admin_url( 'admin.php?page=ellada-social&recipe=' . $id ) );
			}
		}
	}
	foreach ( $ev as &$list ) {
		usort( $list, fn( $a, $b ) => $a[0] <=> $b[0] );
	}
	return $ev;
}

function ellada_spro_page_calendar() {
	if ( ! get_transient( 'ellada_sp_fresh' ) ) {
		ellada_sp_refresh( 21 );
		set_transient( 'ellada_sp_fresh', 1, 6 * HOUR_IN_SECONDS );
	}
	ellada_spro_styles();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$mq = preg_match( '/^(\d{4})-(\d{2})$/', sanitize_text_field( wp_unslash( $_GET['m'] ?? '' ) ), $mm ) ? array( (int) $mm[1], (int) $mm[2] ) : array( (int) wp_date( 'Y' ), (int) wp_date( 'n' ) );
	list( $y, $m ) = $mq;
	$tz    = wp_timezone();
	$first = new DateTimeImmutable( sprintf( '%04d-%02d-01', $y, $m ), $tz );
	$ev    = ellada_spro_month_events( $y, $m );
	$base  = admin_url( 'admin.php?page=ellada-social&tab=imerologio' );
	$names = array( 1 => 'Ιανουάριος', 'Φεβρουάριος', 'Μάρτιος', 'Απρίλιος', 'Μάιος', 'Ιούνιος', 'Ιούλιος', 'Αύγουστος', 'Σεπτέμβριος', 'Οκτώβριος', 'Νοέμβριος', 'Δεκέμβριος' );
	$today = wp_date( 'Y-m-d' );
	$st    = array(
		'proposed'  => 'πρόταση',
		'approved'  => 'εγκρίθηκε',
		'scheduled' => 'προγραμματισμένη',
		'sent'      => 'ανέβηκε',
		'error'     => 'σφάλμα',
		'skipped'   => 'παραλείφθηκε',
		'ready'     => 'έτοιμη',
	);
	?>
	<div class="esc-nav">
		<a class="button" href="<?php echo esc_url( add_query_arg( 'm', $first->modify( '-1 month' )->format( 'Y-m' ), $base ) ); ?>">← <?php echo esc_html( $names[ (int) $first->modify( '-1 month' )->format( 'n' ) ] ); ?></a>
		<h2><?php echo esc_html( $names[ $m ] . ' ' . $y ); ?></h2>
		<a class="button" href="<?php echo esc_url( add_query_arg( 'm', $first->modify( '+1 month' )->format( 'Y-m' ), $base ) ); ?>"><?php echo esc_html( $names[ (int) $first->modify( '+1 month' )->format( 'n' ) ] ); ?> →</a>
	</div>
	<table class="esc-cal">
		<thead><tr><?php foreach ( array( 'Δευ', 'Τρί', 'Τετ', 'Πέμ', 'Παρ', 'Σάβ', 'Κυρ' ) as $d ) : ?><th scope="col"><?php echo esc_html( $d ); ?></th><?php endforeach; ?></tr></thead>
		<tbody>
		<?php
		$d = $first->modify( '-' . ( (int) $first->format( 'N' ) - 1 ) . ' days' );
		for ( $w = 0; $w < 6; $w++ ) {
			if ( $w > 3 && (int) $d->format( 'n' ) !== $m ) {
				break;
			}
			echo '<tr>';
			for ( $i = 0; $i < 7; $i++ ) {
				$ds  = $d->format( 'Y-m-d' );
				$cls = ( (int) $d->format( 'n' ) !== $m ? 'is-out' : '' ) . ( $ds === $today ? ' is-today' : '' );
				echo '<td class="' . esc_attr( trim( $cls ) ) . '"><span class="esc-d">' . (int) $d->format( 'j' ) . '</span>';
				foreach ( $ev[ $ds ] ?? array() as $e ) {
					$tip = wp_date( 'H:i', $e[0] ) . ' · ' . $e[1] . ' · ' . ( $st[ $e[2] ] ?? $e[2] );
					echo '<a class="esc-ev is-' . esc_attr( $e[2] ) . '" href="' . esc_url( $e[4] ) . '" title="' . esc_attr( $tip ) . '">';
					foreach ( $e[3] as $n ) {
						echo '<span class="esc-net">' . esc_html( $n ) . '</span>';
					}
					echo esc_html( wp_date( 'H:i', $e[0] ) . ' ' . $e[1] ) . '</a>';
				}
				echo '</td>';
				$d = $d->modify( '+1 day' );
			}
			echo '</tr>';
		}
		?>
		</tbody>
	</table>
	<p class="esc-legend">
		<span><span class="esc-ev" style="display:inline-block">πρόταση</span></span>
		<span><span class="esc-ev is-scheduled" style="display:inline-block">εγκρίθηκε / προγραμματισμένη</span></span>
		<span><span class="esc-ev is-sent" style="display:inline-block">ανέβηκε</span></span>
		<span>IG = Instagram · ST = story · FB = Facebook · PIN = Pinterest. Οι προτάσεις φτιάχνονται για τις επόμενες 3 εβδομάδες· με κλικ ανοίγει η ανάρτηση για αλλαγή μέρας, ώρας ή κειμένου.</span>
	</p>
	<?php
}

function ellada_spro_page_stats() {
	ellada_spro_styles();
	$h    = (array) get_option( 'ellada_social_hits', array() );
	$s7   = ellada_spro_hits_sum( 7 );
	$s30  = ellada_spro_hits_sum( 30 );
	$tot7 = array_sum( $s7 );
	$tot3 = array_sum( $s30 );
	// Αναρτήσεις του μήνα.
	$posts = array();
	$mstart = strtotime( wp_date( 'Y-m-01' ) . ' 00:00:00' );
	foreach ( ellada_sp_plan() as $it ) {
		foreach ( array_keys( (array) ( $it['sent'] ?? array() ) ) as $n ) {
			if ( ( $it['done'] ?? $it['ts'] ) >= $mstart ) {
				$posts[ $n ] = ( $posts[ $n ] ?? 0 ) + 1;
			}
		}
		if ( 'sent' === $it['status'] && ! empty( $it['manual'] ) && ( $it['done'] ?? 0 ) >= $mstart ) {
			foreach ( array_keys( (array) $it['nets'] ) as $n ) {
				$posts[ $n ] = ( $posts[ $n ] ?? 0 ) + 1;
			}
		}
	}
	$plabel = array(
		'ig'    => 'Instagram',
		'story' => 'Stories',
		'fb'    => 'Facebook',
		'pin'   => 'Pinterest',
	);
	?>
	<div class="est-cards">
		<div class="est-card"><b><?php echo (int) $tot7; ?></b><span>επισκέψεις από τα social · 7 μέρες</span></div>
		<div class="est-card"><b><?php echo (int) $tot3; ?></b><span>επισκέψεις από τα social · 30 μέρες</span></div>
		<?php foreach ( $s30 as $k => $n ) : ?>
			<div class="est-card"><b><?php echo (int) $n; ?></b><span><?php echo esc_html( ellada_spro_src_label( $k ) ); ?> · 30 μέρες</span></div>
		<?php endforeach; ?>
		<?php foreach ( $posts as $n => $c ) : ?>
			<div class="est-card"><b><?php echo (int) $c; ?></b><span>αναρτήσεις <?php echo esc_html( $plabel[ $n ] ?? $n ); ?> αυτόν τον μήνα</span></div>
		<?php endforeach; ?>
	</div>
	<h2>Επισκέψεις ανά μέρα (30 μέρες)</h2>
	<?php
	$max  = 1;
	$rows = array();
	for ( $i = 29; $i >= 0; $i-- ) {
		$d       = wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
		$n       = array_sum( (array) ( $h['d'][ $d ] ?? array() ) );
		$rows[]  = array( $d, $n );
		$max     = max( $max, $n );
	}
	echo '<div class="est-bars" role="img" aria-label="Επισκέψεις ανά μέρα">';
	foreach ( $rows as $r ) {
		echo '<i class="' . ( $r[1] ? '' : 'is-zero' ) . '" style="height:' . esc_attr( (string) max( 2, round( 100 * $r[1] / $max ) ) ) . '%" title="' . esc_attr( wp_date( 'j/n', strtotime( $r[0] ) ) . ': ' . $r[1] ) . '"></i>';
	}
	echo '</div>';

	$camps = (array) ( $h['c'] ?? array() );
	uasort( $camps, fn( $a, $b ) => array_sum( array_diff_key( $b, array( 't' => 1 ) ) ) <=> array_sum( array_diff_key( $a, array( 't' => 1 ) ) ) );
	?>
	<h2 style="margin-top:22px">Ποιες αναρτήσεις έφεραν επισκέπτες</h2>
	<?php if ( $camps ) : ?>
		<table class="est-tab"><thead><tr><th>Ανάρτηση</th><th>Από πού</th><th>Επισκέψεις</th><th>Τελευταία</th></tr></thead><tbody>
		<?php foreach ( array_slice( $camps, 0, 30, true ) as $c => $row ) : ?>
			<?php
			$t   = (int) ( $row['t'] ?? 0 );
			unset( $row['t'] );
			$src = array();
			foreach ( $row as $k => $n ) {
				$src[] = ellada_spro_src_label( $k ) . ' ' . $n;
			}
			?>
			<tr><td><?php echo esc_html( ellada_spro_camp_label( (string) $c ) ); ?></td><td><?php echo esc_html( implode( ' · ', $src ) ); ?></td><td><b><?php echo (int) array_sum( $row ); ?></b></td><td><?php echo esc_html( $t ? wp_date( 'j/n H:i', $t ) : '' ); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	<?php else : ?>
		<p class="esoc-note">Δεν υπάρχουν μετρήσεις ακόμα. Θα εμφανίζονται μόλις κάποιος ανοίξει το site από σύνδεσμο μιας ανάρτησης ή από τη σελίδα «link στο bio».</p>
	<?php endif; ?>
	<?php
	// Hashtags που επαναλαμβάνονται.
	$tags = array();
	foreach ( ellada_sp_plan() as $it ) {
		if ( 'skipped' === $it['status'] || $it['ts'] < time() - 30 * DAY_IN_SECONDS ) {
			continue;
		}
		preg_match_all( '/#[^\s#]+/u', (string) ( $it['nets']['ig']['text'] ?? '' ), $m );
		foreach ( array_unique( $m[0] ) as $t ) {
			$tags[ $t ] = ( $tags[ $t ] ?? 0 ) + 1;
		}
	}
	arsort( $tags );
	$n_items = 0;
	foreach ( ellada_sp_plan() as $it ) {
		if ( 'skipped' !== $it['status'] && $it['ts'] >= time() - 30 * DAY_IN_SECONDS && ! empty( $it['nets']['ig'] ) ) {
			$n_items++;
		}
	}
	?>
	<h2 style="margin-top:22px">Hashtags στις αναρτήσεις Instagram (πρόγραμμα, 30 μέρες)</h2>
	<p class="esoc-note">Όσα μπαίνουν σχεδόν σε κάθε ανάρτηση καλό είναι να εναλλάσσονται· αλλάζουν από τις Ρυθμίσεις.</p>
	<p>
	<?php foreach ( array_slice( $tags, 0, 40, true ) as $t => $n ) : ?>
		<span class="esoc-chip <?php echo $n_items > 2 && $n / $n_items > 0.7 ? 'is-sch' : ''; ?>"><?php echo esc_html( $t . ' · ' . $n ); ?></span>
	<?php endforeach; ?>
	</p>
	<p class="esoc-note" style="margin-top:18px">Πώς μετράμε: κάθε σύνδεσμος των αναρτήσεων έχει μια σήμανση (utm). Όταν κάποιος ανοίγει τη σελίδα, μετράμε μία επίσκεψη και η σήμανση φεύγει από τη διεύθυνση. Χωρίς cookies και χωρίς υπηρεσίες τρίτων· οι δικές σας επισκέψεις (συνδεδεμένοι συντάκτες) δεν μετρούν. Προβολές και «likes» θα έρθουν από το Meta όταν συνδεθούν οι λογαριασμοί.</p>
	<?php
}

function ellada_spro_page_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		echo '<p>Μόνο ο διαχειριστής αλλάζει τις ρυθμίσεις.</p>';
		return;
	}
	ellada_spro_styles();
	$s    = ellada_spro_set();
	$link = ellada_spro_link_url();
	$on   = function_exists( 'ellada_feature' ) && ellada_feature( 'social_link' );
	$ta   = function ( $k, $label, $help = '', $rows = 6 ) use ( $s ) {
		echo '<p><label for="esr-' . esc_attr( $k ) . '"><b>' . esc_html( $label ) . '</b></label><br><textarea id="esr-' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" rows="' . (int) $rows . '">' . esc_textarea( $s[ $k ] ) . '</textarea>' . ( $help ? '<span class="esoc-note">' . esc_html( $help ) . '</span>' : '' ) . '</p>';
	};
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="esoc-help" style="max-width:none">
		<?php wp_nonce_field( 'ellada_social_set' ); ?>
		<input type="hidden" name="action" value="ellada_social_set">

		<h2>Πρότυπα κειμένων συνταγής</h2>
		<p class="esr-ph esoc-note">Μπορείτε να χρησιμοποιήσετε:
			<code>{titlos}</code> <code>{apo}</code> (π.χ. «από την Κρήτη») <code>{perigrafi}</code> <code>{istoria}</code> (1η πρόταση) <code>{istoria2}</code> (2 προτάσεις)
			<code>{stoixeia}</code> (⏱ χρόνος · 🍽 μερίδες · δυσκολία) <code>{stoixeia_apla}</code> (χωρίς εικονίδια) <code>{link}</code> <code>{hashtags}</code>.
			Κενές γραμμές που περισσεύουν σβήνονται μόνες τους. Αν αδειάσετε ένα πεδίο, επιστρέφει το αρχικό.</p>
		<div class="esr-grid">
			<div><?php $ta( 'tpl_ig', 'Instagram (post & carousel)', '', 9 ); ?></div>
			<div><?php $ta( 'tpl_fb', 'Facebook', '', 9 ); ?></div>
			<div><?php $ta( 'tpl_pin_t', 'Pinterest · τίτλος (έως 100 χαρακτήρες)', '', 2 ); ?><?php $ta( 'tpl_pin', 'Pinterest · περιγραφή (έως 500)', '', 4 ); ?></div>
			<div>
				<?php $ta( 'tpl_ever', '«Από το αρχείο» · πρώτη γραμμή', 'Οι παλιές συνταγές ξαναπροτείνονται τα Σάββατα με αυτή την αρχή και με τις εικόνες του carousel.', 2 ); ?>
				<p><label><b>Μια συνταγή ξαναπροτείνεται μετά από</b> <input type="number" name="ever_months" min="1" max="24" value="<?php echo (int) $s['ever_months']; ?>" style="width:70px"> μήνες</label></p>
			</div>
		</div>

		<h2 style="margin-top:26px">Hashtags</h2>
		<div class="esr-grid">
			<div><?php $ta( 'tags_common', 'Σταθερά (σε κάθε ανάρτηση, μετά τα ειδικά)', '', 3 ); ?>
				<p><label><b>Μέγιστος αριθμός hashtags</b> <input type="number" name="tags_max" min="3" max="30" value="<?php echo (int) $s['tags_max']; ?>" style="width:70px"></label> <span class="esoc-note">Το Instagram προτείνει λίγα και σχετικά· όριο 30.</span></p>
			</div>
			<div><?php $ta( 'tags_region', 'Ανά περιφέρεια («Περιφέρεια: #a #b» ανά γραμμή)', '', 8 ); ?></div>
			<div><?php $ta( 'tags_occ', 'Ανά γιορτή/περίσταση («slug ή όνομα: #a #b»)', 'Π.χ. xristougenna, protoxronia, pasxa, sarakosti.', 5 ); ?></div>
		</div>

		<h2 style="margin-top:26px">Pinterest</h2>
		<p><label><b>Κωδικός επαλήθευσης του site</b><br><input type="text" name="pin_verify" value="<?php echo esc_attr( $s['pin_verify'] ); ?>" class="regular-text" autocomplete="off" placeholder="π.χ. 1a2b3c4d…"></label><br>
			<span class="esoc-note">Pinterest → Ρυθμίσεις → Διεκδίκηση → Ιστότοποι → «Προσθήκη ετικέτας HTML»: αντιγράψτε μόνο την τιμή του <code>content="…"</code>. Μπαίνει μόνη της στο site.</span></p>

		<h2 style="margin-top:26px">Σελίδα «link στο bio»</h2>
		<p class="esoc-note">Διεύθυνση: <code><?php echo esc_html( $link ); ?></code> — <?php echo $on ? '<b style="color:#2F7A4A">ενεργή</b>' : '<b>δεν είναι ενεργή ακόμα</b> (προεπισκόπηση: <a href="' . esc_url( add_query_arg( 'ellada_demo', 'link', $link ) ) . '" target="_blank" rel="noopener">άνοιγμα ↗</a>)'; ?>. Μπαίνει στο προφίλ του Instagram (και του Pinterest).</p>
		<?php $ta( 'link_intro', 'Κείμενο κάτω από το λογότυπο', '', 2 ); ?>

		<h2 style="margin-top:26px">Εβδομαδιαίο email</h2>
		<p><label><input type="checkbox" name="email_on" value="1" <?php checked( ! empty( $s['email_on'] ) ); ?>> Κάθε Δευτέρα 08:40, οι αναρτήσεις της εβδομάδας και όσες περιμένουν έγκριση</label></p>
		<p><label>Προς <input type="email" name="email_to" value="<?php echo esc_attr( $s['email_to'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></label></p>

		<p class="esoc-row" style="margin-top:20px">
			<button class="button button-primary esoc-go" name="do" value="save">Αποθήκευση</button>
			<button class="button" name="do" value="rebuild" data-esoc-confirm="Να ξαναγραφτούν τα κείμενα όλων των συνταγών με τα νέα πρότυπα; Οι αλλαγές που κάνατε με το χέρι στα κείμενα των συνταγών θα χαθούν.">Αποθήκευση & νέα κείμενα σε όλες τις συνταγές</button>
			<button class="button" name="do" value="testmail">Δοκιμαστικό email τώρα</button>
		</p>
	</form>
	<?php
}
