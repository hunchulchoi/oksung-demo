(function () {
	var ENDPOINT = '/wp-json/oksung/v1/search-parts';
	var seq = 0;

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function highlight(title, q) {
		var i = title.toLowerCase().indexOf(q.toLowerCase());
		if (i < 0 || !q) return esc(title);
		return esc(title.slice(0, i)) + '<mark>' + esc(title.slice(i, i + q.length)) + '</mark>' + esc(title.slice(i + q.length));
	}

	function attach(input) {
		var wrap = input.closest('.oksung-search');
		if (!wrap || wrap.dataset.suggestInit) return;
		wrap.dataset.suggestInit = '1';

		var box = document.createElement('div');
		box.className = 'oksung-search-suggest';
		box.setAttribute('role', 'listbox');
		box.hidden = true;
		wrap.appendChild(box);
		input.setAttribute('aria-autocomplete', 'list');
		input.setAttribute('aria-expanded', 'false');
		input.setAttribute('autocomplete', 'off');

		var items = [];
		var active = -1;
		var timer = null;

		function close() {
			box.hidden = true;
			input.setAttribute('aria-expanded', 'false');
			active = -1;
		}

		function render(list, q) {
			items = list;
			active = -1;
			if (!list.length) {
				box.innerHTML = '<div class="oksung-suggest-empty" role="option" aria-disabled="true">검색 결과가 없습니다.</div>';
			} else {
				box.innerHTML = list.map(function (r, i) {
					return '<a class="oksung-suggest-item" role="option" id="oksung-opt-' + i + '" href="' + esc(r.url) + '" aria-selected="false">' +
						(r.thumb ? '<img src="' + esc(r.thumb) + '" alt="" width="24" height="24" loading="lazy">' : '<span class="oksung-suggest-noimg" aria-hidden="true"></span>') +
						'<span class="oksung-suggest-title">' + highlight(r.title, q) + '</span>' +
						(r.type && r.type.length ? '<span class="oksung-suggest-type">' + esc(r.type.join(', ')) + '</span>' : '') +
						'</a>';
				}).join('');
			}
			box.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		}

		function renderLoading() {
			box.innerHTML = '<div class="oksung-suggest-loading" role="option" aria-disabled="true">검색 중…</div>';
			box.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		}

		function setActive(i) {
			var opts = box.querySelectorAll('.oksung-suggest-item');
			opts.forEach(function (o) { o.setAttribute('aria-selected', 'false'); });
			active = i;
			if (i >= 0 && opts[i]) {
				opts[i].setAttribute('aria-selected', 'true');
				input.setAttribute('aria-activedescendant', opts[i].id);
			} else {
				input.removeAttribute('aria-activedescendant');
			}
		}

		input.addEventListener('input', function () {
			clearTimeout(timer);
			var q = input.value.trim();
			if (q.length < 1) { close(); return; }
			timer = setTimeout(function () {
				var mySeq = ++seq;
				renderLoading();
				fetch(ENDPOINT + '?q=' + encodeURIComponent(q))
					.then(function (r) { return r.json(); })
					.then(function (list) {
						if (mySeq !== seq) return;
						render(Array.isArray(list) ? list : [], q);
					})
					.catch(function () { close(); });
			}, 200);
		});

		input.addEventListener('keydown', function (e) {
			if (box.hidden) return;
			var opts = box.querySelectorAll('.oksung-suggest-item');
			if (e.key === 'ArrowDown') { e.preventDefault(); setActive(Math.min(active + 1, opts.length - 1)); }
			else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(active - 1, -1)); }
			else if (e.key === 'Escape') { close(); }
			else if (e.key === 'Enter' && active >= 0 && opts[active]) { e.preventDefault(); location.href = opts[active].href; }
		});

		input.addEventListener('blur', function () { setTimeout(close, 150); });
		input.addEventListener('focus', function () {
			if (items.length && input.value.trim()) { box.hidden = false; input.setAttribute('aria-expanded', 'true'); }
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.oksung-search input[type="search"]').forEach(attach);
	});
})();
