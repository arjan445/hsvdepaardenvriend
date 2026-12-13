/* Menu: hamburger, submenu's openklappen en schaduw bij scrollen. */
(function () {
	var header = document.getElementById('pvHeader');
	if (!header) { return; }
	var burger = header.querySelector('.pv-burger');
	var nav = document.getElementById('pvNav');

	function setOpen(open) {
		if (open) { header.style.setProperty('--pv-head', Math.max(0, header.getBoundingClientRect().bottom) + 'px'); }
		header.classList.toggle('is-open', open);
		document.body.classList.toggle('pv-menu-open', open);
		burger.setAttribute('aria-expanded', open ? 'true' : 'false');
		burger.setAttribute('aria-label', open ? 'Menu sluiten' : 'Menu openen');
	}
	if (burger) {
		burger.addEventListener('click', function () { setOpen(!header.classList.contains('is-open')); });
	}
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		setOpen(false);
		header.querySelectorAll('.has-sub.is-open').forEach(function (li) {
			li.classList.remove('is-open');
			li.querySelector('.pv-sub-toggle').setAttribute('aria-expanded', 'false');
		});
	});

	header.querySelectorAll('.pv-sub-toggle').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var li = btn.closest('.has-sub');
			var open = !li.classList.contains('is-open');
			header.querySelectorAll('.has-sub.is-open').forEach(function (o) {
				if (o !== li) { o.classList.remove('is-open'); o.querySelector('.pv-sub-toggle').setAttribute('aria-expanded', 'false'); }
			});
			li.classList.toggle('is-open', open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	});
	document.addEventListener('click', function (e) {
		if (!nav.contains(e.target)) {
			header.querySelectorAll('.has-sub.is-open').forEach(function (o) { o.classList.remove('is-open'); });
		}
	});

	/* Schaduw zodra de pagina gescrold is. Met een IntersectionObserver op een markering bovenaan:
	   geen scrollY/afmetingen opvragen, dus geen gedwongen layout (forced reflow). */
	var mark = document.createElement('div');
	mark.setAttribute('aria-hidden', 'true');
	mark.style.cssText = 'position:absolute;top:0;left:0;width:1px;height:8px;pointer-events:none;visibility:hidden';
	document.body.prepend(mark);
	new IntersectionObserver(function (entries) {
		header.classList.toggle('is-scrolled', !entries[entries.length - 1].isIntersecting);
	}).observe(mark);

	window.matchMedia('(min-width: 992px)').addEventListener('change', function (m) {
		if (m.matches) { setOpen(false); }
	});
})();
