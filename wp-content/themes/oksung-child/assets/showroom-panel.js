/** Left product list shared by 3D markers, 2D markers and the component list. */
(function (root) {
	'use strict';
	const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
	const safeUrl = value => {
		try {
			const url = new URL(value || '', 'https://showroom.invalid');
			return value && ['http:', 'https:'].includes(url.protocol) ? value : '';
		} catch { return ''; }
	};
	function selectProducts(products, category, query = '') {
		const q = query.trim().toLocaleLowerCase();
		return products.filter(p => (category === 'all' || p.categorySlug === category) &&
			(!q || [p.name, p.code, p.material, p.size, p.color, ...(p.specs || []).map(s => s.value)]
				.join(' ').toLocaleLowerCase().includes(q)));
	}
	function inquiryLink(base, code) {
		const url = new URL(safeUrl(base) || '/inquiry/', 'https://showroom.invalid');
		url.searchParams.set('part', code);
		return url.origin === 'https://showroom.invalid' ? url.pathname + url.search + url.hash : url.href;
	}
	function productMarkup(p, inquiryUrl, t) {
		const image = safeUrl(p.image), detail = safeUrl(p.url);
		const specs = (p.specs || []).filter(s => s.value);
		return `<li class="parts-panel-card"><div class="parts-panel-product">` +
			(image ? `<img src="${esc(image)}" alt="${esc(p.name)}" loading="lazy" width="88" height="88">` : '<span class="parts-panel-placeholder" aria-hidden="true">—</span>') +
			`<div><small>${esc(p.code)}</small><h3>${esc(p.name)}</h3><p>${esc([p.material,p.size,p.color].filter(Boolean).join(' · '))}</p></div></div>` +
			(specs.length || p.desc ? `<details><summary>${esc(t('specs','스펙'))}</summary><p>${esc(p.desc || '')}</p><dl>${specs.map(s=>`<div><dt>${esc(s.key)}</dt><dd>${esc(s.value)}</dd></div>`).join('')}</dl></details>` : '') +
			`<div class="parts-panel-card-actions">${detail ? `<a href="${esc(detail)}">${esc(t('viewDetails','자세히 보기'))}</a>` : ''}` +
			`<a class="parts-panel-inquiry" href="${esc(inquiryLink(inquiryUrl,p.code))}">${esc(t('inquirePart','이 부품 문의'))}</a></div></li>`;
	}
	function create(dialog, { products, inquiryUrl, t }) {
		const title = dialog.querySelector('#partsPanelTitle');
		const copy = dialog.querySelector('#partsPanelCopy');
		const search = dialog.querySelector('#partsPanelSearch');
		const list = dialog.querySelector('#partsPanelList');
		const count = dialog.querySelector('#partsPanelCount');
		const empty = dialog.querySelector('#partsPanelEmpty');
		const more = dialog.querySelector('#partsPanelMore');
		let category = '', limit = 24, trigger = null, previousOverflow = '';
		function render() {
			const matches = selectProducts(products, category, search.value);
			list.innerHTML = matches.slice(0,limit).map(p=>productMarkup(p,inquiryUrl,t)).join('');
			count.textContent = t('panelCount','%1$d / %2$d', Math.min(limit,matches.length), matches.length);
			empty.hidden = matches.length !== 0;
			more.hidden = matches.length <= limit;
		}
		search.addEventListener('input',()=> { limit = 24; render(); });
		more.addEventListener('click',()=> {
			const nextIndex = limit;
			limit += 24; render();
			const next = list.children[nextIndex];
			if (next) { next.tabIndex = -1; next.focus(); }
		});
		dialog.querySelector('#closePartsPanel').addEventListener('click',()=>dialog.close());
		// Capture Escape before a search input consumes it to clear its value.
		dialog.addEventListener('keydown', event => {
			if (event.key === 'Escape') { event.preventDefault(); dialog.close(); return; }
			if (event.key !== 'Tab') return;
			const focusable = [...dialog.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), summary, [tabindex="0"]')]
				.filter(el => el.getClientRects().length > 0);
			const first = focusable[0], last = focusable[focusable.length - 1];
			if (!first) return;
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault(); last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault(); first.focus();
			}
		}, true);
		// Native dialog provides focus containment and inert background.
		let backdropDown = false;
		const outside = event => {
			const r = dialog.getBoundingClientRect();
			return event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom;
		};
		dialog.addEventListener('pointerdown',event=> { backdropDown = event.target === dialog && outside(event); });
		dialog.addEventListener('click',event=> {
			if (backdropDown && event.target === dialog && outside(event)) dialog.close();
			backdropDown = false;
		});
		dialog.addEventListener('close',()=> {
			document.body.style.overflow = previousOverflow;
			if (trigger?.isConnected) trigger.focus();
		});
		return { open(selection, source) {
			category = selection.category || '';
			title.textContent = selection.title || t('allParts','전체 부품');
			copy.textContent = selection.copy || '';
			search.value = ''; limit = 24; render();
			if (!dialog.open) {
				trigger = source || document.activeElement;
				previousOverflow = document.body.style.overflow;
				dialog.showModal();
				document.body.style.overflow = 'hidden';
			}
			dialog.querySelector('.parts-panel-body').scrollTop = 0;
			dialog.querySelector('#closePartsPanel').focus();
		} };
	}
	const api = { selectProducts, productMarkup, inquiryLink, create };
	if (typeof module !== 'undefined' && module.exports) module.exports = api;
	else root.OksungPartsPanel = api;
})(typeof window !== 'undefined' ? window : this);
