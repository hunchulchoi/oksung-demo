(function () {
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		document.querySelectorAll('.oksung-reveal').forEach(function (el) {
			el.classList.add('is-visible');
		});
		return;
	}

	var nodes = document.querySelectorAll('.oksung-reveal');
	if (!nodes.length || !('IntersectionObserver' in window)) {
		nodes.forEach(function (el) {
			el.classList.add('is-visible');
		});
		return;
	}

	var io = new IntersectionObserver(
		function (entries) {
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) return;
				entry.target.classList.add('is-visible');
				io.unobserve(entry.target);
			});
		},
		{ rootMargin: '0px 0px -8% 0px', threshold: 0.12 }
	);

	nodes.forEach(function (el, i) {
		el.style.setProperty('--index', String(i));
		io.observe(el);
	});
})();
