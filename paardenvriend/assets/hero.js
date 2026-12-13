/* Kopfoto-slider: wisselt elke 6 seconden met een zachte overgang; pauzeert bij hover en als het tabblad niet zichtbaar is. */
(function () {
	var hero = document.querySelector('.pv-hero.is-slider');
	if (!hero) { return; }
	var slides = hero.querySelectorAll('.pv-hero-img');
	var dots = hero.querySelectorAll('.pv-hero-dots button');
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var i = 0, timer = null, paused = false;

	function show(n) {
		slides[i].classList.remove('is-active');
		if (dots[i]) { dots[i].classList.remove('is-active'); dots[i].removeAttribute('aria-current'); }
		i = (n + slides.length) % slides.length;
		var img = slides[i];
		if (img.loading === 'lazy') { img.loading = 'eager'; }
		img.classList.add('is-active');
		if (dots[i]) { dots[i].classList.add('is-active'); dots[i].setAttribute('aria-current', 'true'); }
	}
	function start() {
		if (reduce) { return; }
		stop();
		timer = setInterval(function () { if (!paused && !document.hidden) { show(i + 1); } }, 6000);
	}
	function stop() { if (timer) { clearInterval(timer); timer = null; } }

	dots.forEach(function (d, n) { d.addEventListener('click', function () { show(n); start(); }); });
	hero.addEventListener('mouseenter', function () { paused = true; });
	hero.addEventListener('mouseleave', function () { paused = false; });

	/* Swipen op telefoon */
	var x0 = null;
	hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
	hero.addEventListener('touchend', function (e) {
		if (x0 === null) { return; }
		var dx = e.changedTouches[0].clientX - x0;
		if (Math.abs(dx) > 40) { show(i + (dx < 0 ? 1 : -1)); start(); }
		x0 = null;
	});

	/* Volgende foto alvast laden */
	/* (pas na het laden van de pagina, zodat de eerste weergave er geen last van heeft) */
	function preloadNext() { if (slides[1] && slides[1].loading === 'lazy') { slides[1].loading = 'eager'; } }
	if (document.readyState === 'complete') { setTimeout(preloadNext, 4000); }
	else { window.addEventListener('load', function () { setTimeout(preloadNext, 4000); }); }
	start();
})();
