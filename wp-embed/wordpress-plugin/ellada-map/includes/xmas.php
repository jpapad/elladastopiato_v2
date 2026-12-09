<?php
/**
 * Γιορτινή διακόσμηση (1.51.0), πίσω από τη λειτουργία «xmas» (προβολή ?ellada_demo=xmas, με &xmas_day=YYYY-MM-DD
 * για άλλη μέρα· &flouri=1 δείχνει το φλουρί σε κάθε συνταγή).
 *
 * Ο server τυπώνει τα κομμάτια από 25/11 ως 8/1· την ακριβή φάση την αποφασίζει ένα μικρό script στο <head>
 * με την ημερομηνία του επισκέπτη (για να μη μένει «κολλημένη» φάση στην cache):
 *   xmas  1–24/12   λωρίδα «Το χριστουγεννιάτικο τραπέζι» + «N μέρες ως τα Χριστούγεννα»
 *   noel  25–30/12  «Χρόνια πολλά!» + «N μέρες ως την Πρωτοχρονιά»
 *   ny    31/12–6/1 «Καλή χρονιά!» · 1–6/1 το φλουρί κρύβεται κάθε μέρα σε μία συνταγή
 * Από 7/1 δεν φαίνεται τίποτα. Μόνο CSS + μικρά SVG· τίποτα στην εκτύπωση. Τα κομμάτια:
 *   λωρίδα πάνω (wp_body_open) · αστέρι στο λογότυπο · αστέρια + «Καλά Χριστούγεννα» στο hero της αρχικής ·
 *   κορδέλα «✦ Χριστούγεννα» στις κάρτες · χαιρετισμός στο footer · κορδέλα «Κάθε τόπος» μόνο με γιορτινά πιάτα · φλουρί.
 */

defined( 'ABSPATH' ) || exit;

const ELLADA_XMAS_COLLECTION = 197;

function ellada_xmas_demo() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return isset( $_GET['ellada_demo'] ) && 'xmas' === $_GET['ellada_demo'];
}

/** Ανοιχτό και μέσα στο χρονικό παράθυρο του server (25/11–8/1). */
function ellada_xmas_on() {
	static $on = null;
	if ( null !== $on ) {
		return $on;
	}
	if ( is_admin() ) {
		return $on = false;
	}
	if ( ellada_xmas_demo() ) {
		return $on = true;
	}
	if ( ! function_exists( 'ellada_feature' ) || ! ellada_feature( 'xmas' ) ) {
		return $on = false;
	}
	$md = (int) wp_date( 'nd' );
	return $on = ( $md >= 1125 || $md <= 108 );
}

/** Οι γιορτινές συνταγές (ετικέτα Χριστούγεννα/Πρωτοχρονιά). */
function ellada_xmas_recipe_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'ellada_recipe',
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'tax_query'      => array( array( 'taxonomy' => 'recipe_occasion', 'field' => 'slug', 'terms' => array( 'xristougenna', 'protoxronia' ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			)
		);
	}
	return $ids;
}

function ellada_xmas_svg( $kind ) {
	switch ( $kind ) {
		case 'star':
			return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 0l2.4 9.6L24 12l-9.6 2.4L12 24l-2.4-9.6L0 12l9.6-2.4z" fill="currentColor"/></svg>';
		case 'boat':
			return '<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><path d="M6 42h52l-8 12H14z" fill="#D29A48"/><path d="M31 9v31" stroke="#D29A48" stroke-width="2.5"/><path d="M33.5 12 50 38H33.5z" fill="#D29A48"/><path d="M28.5 16 15 38h13.5z" fill="#D29A48" opacity=".7"/><path d="M31 1l1.2 4.3 4.3 1.2-4.3 1.2L31 12l-1.2-4.3-4.3-1.2 4.3-1.2z" fill="#DDB06C"/><path d="M10 58q5-3 10 0t10 0 10 0 10 0 10 0" stroke="#D29A48" stroke-width="2" fill="none" opacity=".6"/></svg>';
		case 'rodi':
			return '<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><path d="M24 16l2-9 6 5 6-5 2 9z" fill="#A8323A"/><circle cx="32" cy="38" r="21" fill="#A8323A"/><path d="M20 30q4-8 12-9" stroke="#fff" stroke-opacity=".35" stroke-width="3" fill="none" stroke-linecap="round"/><path d="M44 12q6 2 8 8-7 0-10-5z" fill="#7C9A62"/></svg>';
		case 'coin':
			return '<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><circle cx="32" cy="32" r="29" fill="#D29A48"/><circle cx="32" cy="32" r="23" fill="none" stroke="#F3D79A" stroke-width="2"/><path d="M32 18l3 11 11 3-11 3-3 11-3-11-11-3 11-3z" fill="#F3D79A"/></svg>';
	}
	return '';
}

/* Φάση με την ημερομηνία του επισκέπτη — πριν από την πρώτη εικόνα (χωρίς μετακινήσεις). */
add_action(
	'wp_head',
	function () {
		if ( ! ellada_xmas_on() ) {
			return;
		}
		$demo = ellada_xmas_demo() ? 1 : 0;
		?>
		<script>
		(function(){var d=new Date(),D=<?php echo (int) $demo; ?>,q=location.search.match(/xmas_day=(\d{4})-(\d\d)-(\d\d)/);
		if(D&&q)d=new Date(+q[1],q[2]-1,+q[3],12);
		var m=d.getMonth()+1,n=d.getDate(),p='';
		if(m===12&&n<=24)p=n>=1?'xmas':'';if(m===12&&n>=25&&n<=30)p='noel';if((m===12&&n===31)||(m===1&&n<=6))p='ny';
		if(!p&&D)p='xmas';if(!p)return;
		var h=document.documentElement;h.classList.add('xm-on','xm-'+p);
		try{if(localStorage.getItem('ellada-xm-bar')===p)h.classList.add('xm-bar-x');}catch(e){}
		window.elladaXm={p:p,d:d,demo:D};})();
		</script>
		<?php
	},
	2
);

/* 1 · Λωρίδα πάνω από την κεφαλίδα. */
add_action(
	'wp_body_open',
	function () {
		if ( ! ellada_xmas_on() ) {
			return;
		}
		$col = get_post( ELLADA_XMAS_COLLECTION );
		$url = $col && 'publish' === $col->post_status ? get_permalink( $col ) : get_post_type_archive_link( 'ellada_recipe' );
		$n   = function_exists( 'ellada_collection_recipe_ids' ) && $col ? count( ellada_collection_recipe_ids( ELLADA_XMAS_COLLECTION ) ) : count( ellada_xmas_recipe_ids() );
		$all = $n ? sprintf( '%d συνταγές από όλη την Ελλάδα', $n ) : 'συνταγές από όλη την Ελλάδα';
		printf(
			'<div class="xm-bar" role="region" aria-label="Γιορτές"><span class="xm-bar__ic">%1$s</span><a class="xm-bar__a" href="%2$s"><span class="xm-p-xmas"><b>Το χριστουγεννιάτικο τραπέζι:</b> %3$s</span><span class="xm-p-noel"><b>Χρόνια πολλά!</b> Το γιορτινό τραπέζι: %3$s</span><span class="xm-p-ny"><b>Καλή χρονιά!</b> Πλατσέντα, κουλούρα και ό,τι φέρνει γούρι</span> <span aria-hidden="true">→</span></a><span class="xm-bar__chip" data-xm-chip></span><button type="button" class="xm-bar__x" aria-label="Κλείσιμο">✕</button></div>',
			'<span class="xm-ic-star">' . ellada_xmas_svg( 'star' ) . '</span><span class="xm-ic-rodi">' . ellada_xmas_svg( 'rodi' ) . '</span>', // phpcs:ignore WordPress.Security.EscapeOutput
			esc_url( $url ),
			esc_html( $all )
		);
		?>
		<script>
		(function(){var X=window.elladaXm,b=document.currentScript.previousElementSibling;if(!X||!b)return;
		var d=X.d,y=d.getFullYear(),t=new Date(d.getFullYear(),d.getMonth(),d.getDate());
		function days(a){return Math.round((a-t)/864e5);}
		var c='';if(X.p==='xmas'){var k=days(new Date(y,11,25));c=k===1?'Αύριο Χριστούγεννα':k+' μέρες ως τα Χριστούγεννα';}
		else if(X.p==='noel'){var k2=days(new Date(y+1,0,1));c=k2===1?'Αύριο Πρωτοχρονιά':k2+' μέρες ως την Πρωτοχρονιά';}
		else{c=d.getMonth()===11?'Από αύριο ψάχνουμε το φλουρί':'Ψάξτε το φλουρί στις συνταγές';}
		b.querySelector('[data-xm-chip]').textContent=c;
		document.addEventListener('DOMContentLoaded',function(){var sk=document.querySelector('.skip-link');if(sk&&sk.parentNode)sk.parentNode.insertBefore(b,sk.nextSibling);});
		b.querySelector('.xm-bar__x').addEventListener('click',function(){document.documentElement.classList.add('xm-bar-x');try{localStorage.setItem('ellada-xm-bar',X.p);}catch(e){}});})();
		</script>
		<?php
	},
	5
);

/* 3, 5, 2, 6 · κάρτες, footer, hero, φλουρί (τίποτα δεν αλλάζει θέση: όλα μπαίνουν «από πάνω»). */
add_action(
	'wp_footer',
	function () {
		if ( ! ellada_xmas_on() ) {
			return;
		}
		$urls = array();
		foreach ( ellada_xmas_recipe_ids() as $id ) {
			$urls[] = untrailingslashit( wp_make_link_relative( get_permalink( $id ) ) );
		}
		$all = array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'ellada_recipe',
					'post_status'    => 'publish',
					'posts_per_page' => 300,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			)
		);
		$cur = is_singular( 'ellada_recipe' ) ? (int) get_queried_object_id() : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$force = ellada_xmas_demo() && ! empty( $_GET['flouri'] ) ? 1 : 0;
		?>
		<script>
		(function(){var X=window.elladaXm;if(!X)return;
		var URLS=<?php echo wp_json_encode( $urls ); ?>,ALL=<?php echo wp_json_encode( $all ); ?>,CUR=<?php echo (int) $cur; ?>,FORCE=<?php echo (int) $force; ?>;
		var STAR=<?php echo wp_json_encode( ellada_xmas_svg( 'star' ) ); ?>,BOAT=<?php echo wp_json_encode( ellada_xmas_svg( 'boat' ) ); ?>,RODI=<?php echo wp_json_encode( ellada_xmas_svg( 'rodi' ) ); ?>,COIN=<?php echo wp_json_encode( ellada_xmas_svg( 'coin' ) ); ?>;
		function path(h){try{return new URL(h,location.href).pathname.replace(/\/$/,'');}catch(e){return '';}}
		function rib(){var s=document.createElement('span');s.className='xm-rib';s.innerHTML=STAR+'Χριστούγεννα';return s;}
		/* 3 · κορδέλα στις κάρτες */
		document.querySelectorAll('.ellada-card, .h3x-card, .h3x-big').forEach(function(c){
			var a=c.querySelector('a[href]');if(!a||URLS.indexOf(path(a.href))===-1||c.querySelector('.xm-rib'))return;
			var m=c.querySelector('.ellada-card__media');if(m){m.appendChild(rib());return;}
			var t=c.querySelector('.h3x-tags');if(t)t.insertBefore(rib(),t.firstChild);
		});
		/* 2 · αστέρια στο hero της αρχικής */
		var hero=document.querySelector('.elementor-element-home2-hero');
		if(hero){var s=document.createElement('span');s.className='xm-stars';s.setAttribute('aria-hidden','true');
			[[8,6,16],[16,40,11],[24,20,22],[34,52,10],[12,30,13],[44,8,14],[50,44,10],[60,22,18],[70,50,12],[80,6,13],[86,36,20],[92,14,10],[30,64,9],[66,60,11]].forEach(function(v,i){
				var e=document.createElement('i');e.style.cssText='top:'+v[0]+'%;left:'+v[1]+'%;width:'+v[2]+'px;height:'+v[2]+'px;animation-delay:'+(i*0.7%5).toFixed(1)+'s';e.innerHTML=STAR;s.appendChild(e);});
			hero.appendChild(s);}
		/* 5 · χαιρετισμός στο footer */
		var fc=document.querySelector('.efv2__card');
		if(fc){var g=document.createElement('div');g.className='xm-foot';
			var tt=X.p==='ny'?(X.d.getMonth()===0?'Καλή χρονιά και χρόνια πολλά για τα Φώτα':'Καλή χρονιά!'):'Καλά Χριστούγεννα και καλή χρονιά';
			g.innerHTML='<span class="xm-foot__ic">'+BOAT+RODI+'</span><span class="xm-foot__t"><b>'+tt+'</b><span>από την Ελλάδα στο Πιάτο</span></span>';
			fc.insertBefore(g,fc.firstChild);}
		/* 6 · φλουρί: 1–6/1, μία συνταγή τη μέρα */
		if(!CUR||!ALL.length)return;
		var d=X.d,on=FORCE||(X.p==='ny'&&d.getMonth()===0);if(!on)return;
		var key=d.getFullYear()+'-'+(d.getMonth()+1)+'-'+d.getDate(),h=0;for(var i=0;i<key.length;i++)h=(h*31+key.charCodeAt(i))>>>0;
		if(!FORCE&&ALL[h%ALL.length]!==CUR)return;
		try{if(!FORCE&&localStorage.getItem('ellada-flouri')===key)return;}catch(e){}
		var tries=0;(function place(){
		var title=document.querySelector('.r6-hero__title');
		if(!title&&tries++<25){setTimeout(place,160);return;}
		title=title||document.querySelector('h1');if(!title)return;
		var w=document.createElement('span');w.className='xm-coin-w';
		var b=document.createElement('button');b.type='button';b.className='xm-coin';b.setAttribute('aria-label','Κάτι γυαλίζει εδώ… πατήστε');b.innerHTML=COIN;w.appendChild(b);
		title.parentNode.classList.add('xm-coin-host');title.parentNode.appendChild(w);
		b.addEventListener('click',function(){
			try{localStorage.setItem('ellada-flouri',key);}catch(e){}
			w.remove();
			var t=document.createElement('div');t.className='xm-toast';t.setAttribute('role','dialog');t.setAttribute('aria-label','Βρήκατε το φλουρί');
			t.innerHTML='<span class="xm-toast__c">'+COIN+'</span><span class="xm-toast__t"><b>Βρήκατε το φλουρί!</b><span>Καλή χρονιά, με υγεία και γεμάτο τραπέζι.</span></span><button type="button" class="xm-toast__s">Μοιραστείτε το</button><button type="button" class="xm-toast__x" aria-label="Κλείσιμο">✕</button>';
			document.body.appendChild(t);var sb=t.querySelector('.xm-toast__s');sb.focus();
			sb.addEventListener('click',function(){var tx='Βρήκα το φλουρί στην «Ελλάδα στο Πιάτο»! Καλή χρονιά 🪙',u=location.origin+'/';
				if(navigator.share){navigator.share({text:tx,url:u}).catch(function(){});}
				else if(navigator.clipboard){navigator.clipboard.writeText(tx+' '+u).then(function(){sb.textContent='✓ Αντιγράφηκε';});}});
			t.querySelector('.xm-toast__x').addEventListener('click',function(){t.remove();});
		});
		})();
		})();
		</script>
		<?php
	},
	45
);

/* 7 · «Κάθε τόπος, ένα πιάτο»: στις γιορτές η κορδέλα έχει μόνο γιορτινά πιάτα. */
add_filter(
	'ellada_hc_dishes',
	function ( $names ) {
		if ( ! ellada_xmas_on() ) {
			return $names;
		}
		$x = array();
		foreach ( ellada_xmas_recipe_ids() as $id ) {
			$x[] = trim( preg_split( '/[,(]/u', get_the_title( $id ) )[0] );
		}
		$x = array_values( array_unique( array_filter( $x ) ) );
		return count( $x ) > 3 ? $x : $names;
	}
);
