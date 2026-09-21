(function () {
	document.documentElement.classList.add('js');

	function initReveal() {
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

		nodes.forEach(function (el) {
			io.observe(el);
		});
	}

	function syncHotspotPair(block, partId, on) {
		if (!partId) return;
		block.querySelectorAll('[data-part="' + partId + '"]').forEach(function (el) {
			el.classList.toggle('is-active', on);
		});
	}

	function initHotspotListSync() {
		document.querySelectorAll('.oksung-bag-map-block').forEach(function (block) {
			block.querySelectorAll('.oksung-hotspot, .oksung-hotspot-list a').forEach(function (el) {
				el.addEventListener('mouseenter', function () {
					syncHotspotPair(block, el.getAttribute('data-part'), true);
				});
				el.addEventListener('mouseleave', function () {
					syncHotspotPair(block, el.getAttribute('data-part'), false);
				});
				el.addEventListener('focus', function () {
					syncHotspotPair(block, el.getAttribute('data-part'), true);
				});
				el.addEventListener('blur', function () {
					syncHotspotPair(block, el.getAttribute('data-part'), false);
				});
			});
		});
	}

	initReveal();
	initHotspotListSync();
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
