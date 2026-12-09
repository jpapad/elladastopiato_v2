<?php
/**
 * Πιο σύντομο κινητό (1.60.0), χωρίς flag:
 *   - Συνταγή: «Μυστικά», «Παραλλαγές» και «Ιστορία» δείχνουν την αρχή τους και ανοίγουν με «Δείτε όλο το κείμενο».
 *   - Συνταγή: «Δείτε ακόμα» σε οριζόντια λωρίδα (CSS).
 *   - Λίστες συνταγών: κάρτες με μικρή φωτογραφία αριστερά (CSS, body.ellada-rv4).
 * Μόνο έως 767px· στην εκτύπωση και στον υπολογιστή τίποτα δεν αλλάζει.
 *
 * @package ElladaMap
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_footer',
	function () {
		if ( ! is_singular( 'ellada_recipe' ) ) {
			return;
		}
		?>
<script>
(function(){
	var mq = window.matchMedia('(max-width: 767px)');
	function fold(){
		if (!mq.matches) return;
		document.querySelectorAll('.r6-box--tips, .r6-box--vars, .r6-box--story').forEach(function(b, i){
			if (b.querySelector('.m-fold__in')) return;
			var h = b.querySelector('h2');
			var kids = Array.prototype.slice.call(b.children).filter(function(c){ return c !== h; });
			if (!kids.length) return;
			var w = document.createElement('div'); w.className = 'm-fold__in'; w.id = 'm-fold-' + i;
			kids.forEach(function(c){ w.appendChild(c); });
			b.appendChild(w);
			if (w.scrollHeight < 280) { b.classList.add('m-fold-none'); return; }
			b.classList.add('m-fold');
			var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'm-fold__btn';
			btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-controls', w.id);
			btn.textContent = 'Δείτε όλο το κείμενο';
			btn.addEventListener('click', function(){
				var o = b.classList.toggle('is-open');
				btn.setAttribute('aria-expanded', o ? 'true' : 'false');
				btn.textContent = o ? 'Λιγότερα' : 'Δείτε όλο το κείμενο';
			});
			b.appendChild(btn);
		});
	}
	function go(){ if (document.body.classList.contains('r6-ready') || document.readyState === 'complete') fold(); else setTimeout(go, 120); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
	window.addEventListener('beforeprint', function(){ document.querySelectorAll('.m-fold').forEach(function(b){ b.classList.add('is-open'); }); });
})();
</script>
		<?php
	},
	80
);
