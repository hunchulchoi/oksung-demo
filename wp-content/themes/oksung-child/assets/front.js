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

(function () {
	var toastTimer;
	var message = '현재 데모 버전으로 실제 문의 메일은 발송되지 않습니다.';

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!(form instanceof HTMLFormElement) || !form.matches('.oksung-inquiry-form .wpcf7-form')) return;

		event.preventDefault();
		event.stopImmediatePropagation();

		var toast = document.getElementById('oksung-inquiry-toast');
		if (!toast) return;

		var button = form.querySelector('[type="submit"]');
		if (button) button.disabled = true;

		window.clearTimeout(toastTimer);
		toast.textContent = message;
		toast.classList.add('is-visible');
		toastTimer = window.setTimeout(function () {
			toast.classList.remove('is-visible');
			if (button) button.disabled = false;
		}, 3500);
	}, true);
})();
