/**
 * Oksung Showroom Client Interaction Script
 */
document.addEventListener('DOMContentLoaded', () => {
	const esc = (v) =>
		String(v ?? '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	const safeHex = (v) => (/^#[0-9a-fA-F]{3,8}$/.test(v) ? v : '#484b49');

	const dataEl = document.getElementById('oksung-showroom-data');
	if (!dataEl) {
		return;
	}

	let showroomData;
	try {
		showroomData = JSON.parse(dataEl.textContent);
	} catch (e) {
		console.error('Failed to parse showroom data', e);
		return;
	}

	const { categories = [], products = [], inquiryUrl = '/inquiry/', productsUrl = '/products/', i18n = {} } = showroomData;

	// 번역 포맷: %1$s/%1$d/%s/%d 순서 치환, 키 없으면 ko 기본값
	const t = (key, fallback, ...args) => {
		let s = i18n[key] || fallback || '';
		args.forEach((a, i) => {
			s = s.split('%' + (i + 1) + '$s').join(a).split('%' + (i + 1) + '$d').join(a);
		});
		args.forEach((a) => {
			s = s.replace('%s', a).replace('%d', a);
		});
		return s;
	};

	let selectedCategory = 'all';
	let selectedHotspot = '';
	let lastFocusedCard = null;

	const $ = (s) => document.querySelector(s);
	const $$ = (s) => [...document.querySelectorAll(s)];

	// Check if reduced motion is requested
	const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// Initial active hotspot
	const templateDot = $('#bag-model-template')?.content?.querySelector('.part-dot.active');
	const activeDot = $('.oksung-showroom .part-dot.active') || templateDot || $('.oksung-showroom .part-dot');
	if (activeDot) {
		selectedHotspot = activeDot.dataset.category || '';
	}

	function renderCategories() {
		const catContainer = $('#categories');
		if (!catContainer) return;

		let lastGroup = '';
		catContainer.innerHTML = categories
			.map((c) => {
				let head = '';
				if (c.group && c.group !== lastGroup) {
					head = (lastGroup ? '<div class="group-divider"></div>' : '') + `<p class="side-label">${esc(c.group)}</p>`;
					lastGroup = c.group;
				}
				const isActive = c.id === selectedCategory ? ' active' : '';
				return (
					head +
					`<button type="button" class="category${isActive}" data-id="${esc(c.id)}">` +
					`<span>${esc(c.label)}</span>` +
					`<span>${esc(c.count)}</span>` +
					`</button>`
				);
			})
			.join('');

		$$('.category').forEach((b) => {
			b.onclick = () => {
				selectedCategory = b.dataset.id;
				renderCategories();
				filterProducts();
			};
		});
	}

	function filterProducts() {
		const searchInput = $('#search');
		const materialSelect = $('#material');
		const sizeSelect = $('#size');
		const colorSelect = $('#color');

		const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
		const m = materialSelect ? materialSelect.value : '';
		const s = sizeSelect ? sizeSelect.value : '';
		const c = colorSelect ? colorSelect.value : '';

		const list = products.filter((p) => {
			const catMatch =
				selectedCategory === 'all' ||
				p.categorySlug === selectedCategory ||
				p.category === selectedCategory;

			const queryMatch =
				!q ||
				(p.name + ' ' + p.code + ' ' + p.category + ' ' + p.material + ' ' + p.size + ' ' + p.color)
					.toLowerCase()
					.includes(q);

			const materialMatch = !m || p.material === m;
			const sizeMatch = !s || p.size === s;
			const colorMatch = !c || p.color === c;

			return catMatch && queryMatch && materialMatch && sizeMatch && colorMatch;
		});

		const currentCat = categories.find((cat) => cat.id === selectedCategory);
		const resultTitleEl = $('#resultTitle');
		const resultCountEl = $('#resultCount');
		const gridEl = $('#grid');
		const emptyEl = $('#empty');

		if (resultTitleEl) {
			resultTitleEl.textContent = currentCat ? currentCat.label : t('allParts', '전체 부품');
		}
		if (resultCountEl) {
			const totalInCat = currentCat ? currentCat.count : products.length;
			resultCountEl.textContent = t('countFmt', '%1$d개 표시 / 총 %2$d개', list.length, totalInCat);
		}

		if (gridEl) {
			gridEl.innerHTML = '';
			renderedCount = 0;
			currentList = list;
			renderBatch();

			if (list.length > renderedCount) {
				let sentinel = $('#gridSentinel');
				if (!sentinel) {
					sentinel = document.createElement('div');
					sentinel.id = 'gridSentinel';
					sentinel.setAttribute('aria-hidden', 'true');
					gridEl.after(sentinel);
				}
				if (!gridObserver) {
					gridObserver = new IntersectionObserver(
						(entries) => {
							if (entries.some((e) => e.isIntersecting)) renderBatch();
						},
						{ rootMargin: '600px' }
					);
				}
				gridObserver.disconnect();
				gridObserver.observe(sentinel);
			} else {
				const sentinel = $('#gridSentinel');
				if (sentinel) sentinel.remove();
				if (gridObserver) gridObserver.disconnect();
			}
		}

		if (emptyEl) {
			emptyEl.style.display = list.length ? 'none' : 'block';
		}
	}

	const BATCH = 24;
	let currentList = [];
	let renderedCount = 0;
	let gridObserver = null;

	function cardHtml(p) {
		const imgHtml = p.image
			? `<img src="${esc(p.image)}" alt="${esc(t('imgAltFmt', '%s 제품 이미지', p.name))}" loading="lazy">`
			: `<div class="card-no-img"><span>${esc(p.category)}</span></div>`;

		const specsBadges = [p.material, p.size, p.color]
			.filter(Boolean)
			.map((val) => `<span>${esc(val)}</span>`)
			.join('');

		return (
			`<div role="listitem">` +
			`<button type="button" class="card" data-code="${esc(p.code)}" aria-label="${esc(t('detailFmt', '%1$s (%2$s) 상세 보기', p.name, p.code))}">` +
			`<div class="card-image">` +
			imgHtml +
			`<span class="card-no">${esc(p.code)}</span>` +
			`<i class="swatch" style="background:${safeHex(p.swatch)}" aria-hidden="true"></i>` +
			`</div>` +
			`<div class="card-body">` +
			`<span class="card-kicker">${esc(p.category)}</span>` +
			`<span class="arrow" aria-hidden="true">↗</span>` +
			`<h3>${esc(p.name)}</h3>` +
			`<div class="specs">${specsBadges}</div>` +
			`</div>` +
			`</button>` +
			`</div>`
		);
	}

	function updateLoadMore() {
		const btn = $('#loadMore');
		if (!btn) return;
		const remaining = currentList.length - renderedCount;
		btn.hidden = remaining <= 0;
		if (remaining > 0) {
			btn.textContent = t('loadMoreFmt', '더 보기 (남은 %d개)', remaining);
		}
	}

	function renderBatch() {
		const gridEl = $('#grid');
		if (!gridEl || renderedCount >= currentList.length) {
			updateLoadMore();
			return;
		}
		const batch = currentList.slice(renderedCount, renderedCount + BATCH);
		gridEl.insertAdjacentHTML('beforeend', batch.map(cardHtml).join(''));
		renderedCount += batch.length;
		gridEl.querySelectorAll('.card:not([data-bound])').forEach((card) => {
			card.dataset.bound = '1';
			card.onclick = () => openProduct(card.dataset.code);
		});
		updateLoadMore();
	}

	let baseRadius = null;

	function focusCamera(dot) {
		const viewer = $('.bag-model');
		if (!viewer || !dot || !dot.dataset.position || typeof viewer.getCameraOrbit !== 'function') return;
		const orbit = viewer.getCameraOrbit();
		if (!baseRadius) baseRadius = orbit.radius;
		let theta = orbit.theta;
		if (dot.dataset.normal) {
			const n = dot.dataset.normal.trim().split(/\s+/).map((v) => parseFloat(v));
			if (n.length >= 3 && (Math.abs(n[0]) + Math.abs(n[2])) > 0.01) {
				theta = Math.atan2(n[0], n[2]);
			}
		}
		viewer.cameraTarget = dot.dataset.position;
		viewer.cameraOrbit = `${theta}rad ${orbit.phi}rad ${(baseRadius * 0.62).toFixed(3)}m`;
	}

	function chooseHotspot(button, opts) {
		selectedHotspot = button.dataset.category;
		const viewer = $('.bag-model');
		if (viewer && !(opts && opts.keepRotation)) {
			viewer.autoRotate = false;
		}
		if (opts && opts.focus) {
			focusCamera(button);
		}
		$$('.part-dot').forEach((dot) => {
			dot.classList.toggle('active', dot === button);
			dot.setAttribute('aria-pressed', dot === button ? 'true' : 'false');
		});
		$$('#hotspotList .hotspot-item').forEach((item) => {
			const on = item.dataset.category === selectedHotspot;
			item.classList.toggle('active', on);
			item.setAttribute('aria-pressed', on ? 'true' : 'false');
		});

		const titleEl = $('#hotspotTitle');
		const copyEl = $('#hotspotCopy');
		const findBtn = $('#findProducts');
		const detailEl = $('#hotspotDetail');

		if (titleEl) titleEl.textContent = button.dataset.title || button.dataset.categoryName || '';
		if (copyEl) copyEl.textContent = button.dataset.copy || '';
		if (detailEl) {
			const url = button.dataset.url || '';
			detailEl.hidden = !url;
			if (url) detailEl.href = url;
		}

		const cat = categories.find((c) => c.id === selectedHotspot);
		const count = cat ? cat.count : button.dataset.count || 0;
		if (findBtn) {
			findBtn.textContent = t('viewFmt', '%1$s %2$d개 보기', button.dataset.title || t('thisPart', '해당 부품'), count);
		}
	}

	function moveToProducts(categorySlug) {
		if (!$('#catalog')) {
			window.location.href = productsUrl + '?type=' + encodeURIComponent(categorySlug) + '#catalog';
			return;
		}
		selectedCategory = categorySlug;
		const searchInput = $('#search');
		const materialSelect = $('#material');
		const sizeSelect = $('#size');
		const colorSelect = $('#color');

		if (searchInput) searchInput.value = '';
		if (materialSelect) materialSelect.value = '';
		if (sizeSelect) sizeSelect.value = '';
		if (colorSelect) colorSelect.value = '';

		renderCategories();
		filterProducts();

		const catalog = $('#catalog');
		if (catalog) {
			catalog.scrollIntoView({
				behavior: prefersReducedMotion ? 'auto' : 'smooth',
				block: 'start',
			});
		}
	}

	function openProduct(code) {
		const p = products.find((x) => x.code === code);
		if (!p) return;

		lastFocusedCard = document.activeElement;

		const detailImg = $('#detailImg');
		const detailCode = $('#detailCode');
		const detailName = $('#detailName');
		const detailDesc = $('#detailDesc');
		const specTable = $('#specTable');
		const detailPermalink = $('#detailPermalink');
		const sampleBtn = $('#sampleBtn');

		if (detailImg) {
			detailImg.src = p.image || '';
			detailImg.alt = t('imgAltFmt', '%s 제품 이미지', p.name);
			detailImg.style.display = p.image ? 'block' : 'none';
		}
		if (detailCode) {
			detailCode.textContent = `${p.code} / ${p.category.toUpperCase()}`;
		}
		if (detailName) {
			detailName.textContent = p.name;
		}
		if (detailDesc) {
			detailDesc.textContent = p.desc || '';
		}

		if (specTable) {
			const rows = Array.isArray(p.specs) && p.specs.length > 0
				? p.specs
				: [
						{ key: t('specMaterial', '재질'), value: p.material || '-' },
						{ key: t('specSize', '규격'), value: p.size || '-' },
						{ key: t('specColor', '색상'), value: p.color || '-' },
				  ];
			specTable.innerHTML = rows
				.map(
					(s) =>
						`<div class="spec-cell"><small>${esc(s.key)}</small><strong>${esc(s.value) || '-'}</strong></div>`
				)
				.join('');
		}

		if (detailPermalink) {
			detailPermalink.href = p.url || '#';
		}
		if (sampleBtn) {
			const targetInquiry = inquiryUrl.includes('?') ? `${inquiryUrl}&` : `${inquiryUrl}?`;
			sampleBtn.href = `${targetInquiry}part=${encodeURIComponent(p.code)}`;
		}

		const overlay = $('#overlay');
		const drawer = $('#drawer');
		if (overlay) overlay.classList.add('open');
		if (drawer) {
			drawer.classList.add('open');
			drawer.setAttribute('aria-hidden', 'false');
		}
		document.body.style.overflow = 'hidden';

		const closeBtn = $('#closeDrawer');
		if (closeBtn) {
			closeBtn.focus();
		}
	}

	function closeDrawer() {
		const overlay = $('#overlay');
		const drawer = $('#drawer');
		if (overlay) overlay.classList.remove('open');
		if (drawer) {
			drawer.classList.remove('open');
			drawer.setAttribute('aria-hidden', 'true');
		}
		document.body.style.overflow = '';

		if (lastFocusedCard && typeof lastFocusedCard.focus === 'function') {
			lastFocusedCard.focus();
		}
	}

	function toast(msg) {
		let toastEl = $('#toast');
		if (!toastEl) {
			toastEl = document.createElement('div');
			toastEl.id = 'toast';
			toastEl.className = 'toast';
			document.body.appendChild(toastEl);
		}
		toastEl.textContent = msg;
		toastEl.classList.add('show');
		setTimeout(() => toastEl.classList.remove('show'), 2200);
	}

	// Initialize categories and products — /products/?type={slug} 프리셀렉트
	const urlType = new URLSearchParams(window.location.search).get('type');
	if (urlType && categories.some((c) => c.id === urlType)) {
		selectedCategory = urlType;
	}
	renderCategories();
	filterProducts();

	const findBtn = $('#findProducts');
	if (findBtn) {
		findBtn.onclick = () => moveToProducts(selectedHotspot || 'all');
	}

	const browseAllBtn = $('#browseAll');
	if (browseAllBtn) {
		browseAllBtn.onclick = () => moveToProducts('all');
	}

	// Search and filter events
	const searchInput = $('#search');
	if (searchInput) {
		searchInput.addEventListener('input', filterProducts);
	}

	['material', 'size', 'color'].forEach((id) => {
		const el = $('#' + id);
		if (el) {
			el.addEventListener('change', filterProducts);
		}
	});

	const clearBtn = $('#clear');
	if (clearBtn) {
		clearBtn.onclick = () => {
			if (searchInput) searchInput.value = '';
			['material', 'size', 'color'].forEach((id) => {
				const el = $('#' + id);
				if (el) el.value = '';
			});
			selectedCategory = 'all';
			renderCategories();
			filterProducts();
		};
	}

	// Drawer close events
	const loadMoreBtn = $('#loadMore');
	if (loadMoreBtn) loadMoreBtn.onclick = () => renderBatch();

	const closeBtn = $('#closeDrawer');
	if (closeBtn) closeBtn.onclick = closeDrawer;

	const overlay = $('#overlay');
	if (overlay) overlay.onclick = closeDrawer;

	document.addEventListener('keydown', (e) => {
		const drawer = $('#drawer');
		if (!drawer || !drawer.classList.contains('open')) return;
		if (e.key === 'Escape') {
			closeDrawer();
			return;
		}
		// aria-modal 다이얼로그 — Tab 포커스를 드로어 내부로 순환
		if (e.key === 'Tab') {
			const focusables = drawer.querySelectorAll('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])');
			if (!focusables.length) return;
			const first = focusables[0];
			const last = focusables[focusables.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			} else if (!drawer.contains(document.activeElement)) {
				e.preventDefault();
				first.focus();
			}
		}
	});

	function hasWebGL() {
		try {
			const canvas = document.createElement('canvas');
			const gl = canvas.getContext('webgl2') ||
			         canvas.getContext('webgl', { failIfMajorPerformanceCaveat: false }) ||
			         canvas.getContext('experimental-webgl', { failIfMajorPerformanceCaveat: false });
			const ok = Boolean(gl && (gl instanceof WebGLRenderingContext ||
			         (window.WebGL2RenderingContext && gl instanceof WebGL2RenderingContext)));
			if (gl && gl.getExtension) {
				const ext = gl.getExtension('WEBGL_lose_context');
				if (ext) ext.loseContext();
			}
			return ok;
		} catch (e) {
			return false;
		}
	}

	function showFallback(reason) {
		const showroomEl = $('.oksung-showroom');
		if (showroomEl) {
			showroomEl.classList.add('is-fallback');
			if (reason) showroomEl.dataset.fallbackReason = reason;
		}
		console.warn('showroom: 3D fallback activated', reason || '(unknown)');
		const fallback = $('#showroomFallback') || $('.showroom-fallback');
		if (fallback) {
			fallback.hidden = false;
			fallback.setAttribute('data-active', 'true');
			fallback.style.display = 'block';
		}
		const mount = $('#modelMount');
		if (mount) mount.innerHTML = '';
		const loading = $('#showroomLoading');
		if (loading) loading.style.display = 'none';
		const badge = $('.model-badge');
		if (badge) badge.style.display = 'none';
		const help = $('.showroom-help');
		if (help) help.textContent = t('fallbackHelp', '가방 이미지의 마커를 클릭하거나 아래 목록에서 부품을 확인하세요.');
		initFallbackHotspots();
	}

	function initFallbackHotspots() {
		const hotspots = $$('.oksung-bag-map .oksung-hotspot');
		hotspots.forEach((hs) => {
			hs.onclick = (e) => {
				const catSlug = hs.dataset.category || '';
				const title = hs.dataset.title || hs.getAttribute('aria-label') || '';

				// Direct 1:1 match by category slug, fallback to exact label match
				let matchedCat = catSlug ? categories.find((c) => c.id === catSlug) : null;
				if (!matchedCat && title) {
					matchedCat = categories.find((c) => c.label.trim().toLowerCase() === title.trim().toLowerCase());
				}

				if (matchedCat) {
					e.preventDefault();
					selectedHotspot = matchedCat.id;
					moveToProducts(matchedCat.id);

					const titleEl = $('#hotspotTitle');
					const copyEl = $('#hotspotCopy');
					const findBtn = $('#findProducts');
					const detailEl = $('#hotspotDetail');
					if (titleEl) titleEl.textContent = matchedCat.label;
					if (copyEl) copyEl.textContent = t('exploreFmt', '%s 컬렉션을 탐색합니다.', matchedCat.label);
					if (findBtn) {
						findBtn.textContent = t('viewFmt', '%1$s %2$d개 보기', matchedCat.label, matchedCat.count);
					}
					if (detailEl && hs.href) {
						detailEl.hidden = false;
						detailEl.href = hs.href;
					}

					hotspots.forEach((other) => other.classList.toggle('is-active', other === hs));
				}
			};
		});
	}

	function initModel() {
		const mount = $('#modelMount');
		const template = $('#bag-model-template');
		const fallback = $('#showroomFallback') || $('.showroom-fallback');
		const badge = $('.model-badge');
		const showroomEl = $('.oksung-showroom');

		if (!mount || !template) {
			showFallback('missing-mount');
			return;
		}
		if (!hasWebGL() || document.documentElement.classList.contains('no-webgl')) {
			showFallback('no-webgl');
			return;
		}

		// Guard against model-viewer script block or network timeout
		if (window.customElements) {
			const timeout = setTimeout(() => {
				if (!customElements.get('model-viewer')) {
					showFallback('custom-element-timeout');
				}
			}, 8000);
			customElements.whenDefined('model-viewer').then(() => clearTimeout(timeout));
		}

		try {
			const clone = template.content.cloneNode(true);
			mount.appendChild(clone);

			const modelViewer = mount.querySelector('.bag-model');
			if (!modelViewer) {
				showFallback('missing-model-viewer');
				return;
			}

			const modelLoadTimeout = setTimeout(() => {
				showFallback('model-load-timeout');
			}, 12000);
			modelViewer.addEventListener('error', (err) => {
				clearTimeout(modelLoadTimeout);
				console.warn('model-viewer failed to load 3D model:', err);
				showFallback('model-load-error');
			});
			modelViewer.addEventListener('load', () => {
				clearTimeout(modelLoadTimeout);
				const loading = $('#showroomLoading');
				if (loading) loading.style.display = 'none';
				if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
					modelViewer.autoRotate = false;
				}
			});

			// Hide fallback, show 3D badge
			if (fallback) {
				fallback.hidden = true;
				fallback.removeAttribute('data-active');
				fallback.style.display = 'none';
			}
			if (badge) badge.style.display = 'flex';

			// Bind 3D hotspot events
			mount.querySelectorAll('.part-dot').forEach((dot) => {
				dot.onclick = () => chooseHotspot(dot);
			});

			const activeDot = mount.querySelector('.part-dot.active') || mount.querySelector('.part-dot');
			if (activeDot) {
				selectedHotspot = activeDot.dataset.category || '';
			}
		} catch (e) {
			console.warn('Failed to initialize 3D model:', e);
			showFallback('init-error');
		}
	}

	if ($('#modelMount')) initModel();

	// 핫스팟 목록 클릭 → 해당 마커 선택
	let tourPausedUntil = 0;
	const pauseTour = () => { tourPausedUntil = Date.now() + 15000; };
	$$('#hotspotList .hotspot-item').forEach((item) => {
		item.addEventListener('click', () => {
			pauseTour();
			const dot = $(`#modelMount .part-dot[data-category="${item.dataset.category}"]`);
			const fb = $(`.oksung-bag-map .oksung-hotspot[data-category="${item.dataset.category}"]`);
			if (dot) {
				chooseHotspot(dot, { focus: true });
			} else if (fb) {
				fb.click();
			}
		});
	});

	// 자동 투어: 마커를 순서대로 순회 (reduced-motion이면 비활성)
	if (!prefersReducedMotion) {
		let tourIdx = -1;
		const stage = $('.showroom-stage');
		if (stage) stage.addEventListener('pointerdown', pauseTour);
		setInterval(() => {
			if (document.hidden || Date.now() < tourPausedUntil) return;
			const dots = $$('#modelMount .part-dot');
			if (dots.length < 2) return;
			tourIdx = (tourIdx + 1) % dots.length;
			chooseHotspot(dots[tourIdx], { focus: true });
		}, 3500);
	}

	// Global error safety net for WebGL / model-viewer unhandled errors & promise rejections
	const mvAlive = () => {
		const mv = $('#modelMount model-viewer');
		return mv && mv.loaded;
	};
	window.addEventListener('error', (e) => {
		if (!mvAlive() && e.message && (e.message.includes('WebGL') || e.message.includes('isPresenting') || e.message.includes('model-viewer'))) {
			showFallback('runtime-error');
		}
	});
	window.addEventListener('unhandledrejection', (e) => {
		const reason = e.reason ? (e.reason.message || String(e.reason)) : '';
		if (!mvAlive() && (reason.includes('WebGL') || reason.includes('isPresenting') || reason.includes('model-viewer'))) {
			showFallback('runtime-rejection');
		}
	});
});
