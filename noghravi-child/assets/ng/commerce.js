/* Enhance the existing WooCommerce controls; they remain usable without this file. */
(() => {
	'use strict';

	const normalizeAmount = (value) => value.trim()
		.replace(/[۰-۹٠-٩]/g, (digit) => String(digit.charCodeAt(0) & 15))
		.replace(/٫/g, '.')
		.replace(/٬/g, ',')
		.replace(/^(?=\d{1,3}(?:,\d{3})+(?:\.\d*)?$)[\d,]+/, (group) => group.replace(/,/g, ''));

	function enhanceFilters() {
		const form = document.querySelector('.ng-catalog-toolbar .ng-filter-form');
		if (!form) return;

		// A configured Flatsome sidebar has its own mobile drawer. Keep its
		// native trigger and handlers, but group it under the one filter toggle.
		const drawer = document.querySelector('.category-filtering.show-for-medium');
		const trigger = drawer?.querySelector('a.filter-button[data-open="#shop-sidebar"]');
		const label = trigger?.querySelector('strong');
		if (label && document.querySelector('#shop-sidebar .widget')
			&& form.closest('details.ng-filters')) {
			label.textContent = 'گزینه‌های بیشتر فروشگاه';
			const access = document.createElement('div');
			access.className = 'ng-sidebar-access show-for-medium';
			access.append(trigger);
			form.append(access);
			// Active filter chips and custom content stay above the product grid.
			if (!drawer.textContent.trim() && [...drawer.children].every(child =>
				child.matches('div.inline-block') && !child.childElementCount)) {
				drawer.classList.add('ng-empty-filter-row');
			}
		}

		// WooCommerce supplies the ordering markup, options and change handler.
		// Set its destination to the unpaginated route when already on /page/2/.
		const ordering = form.closest('.ng-catalog-toolbar').querySelector('.woocommerce-ordering');
		if (ordering) ordering.action = form.action;

		const min = form.elements.namedItem('min_price');
		const max = form.elements.namedItem('max_price');
		const fields = [min, max];
		// A price section may have been closed after editing. Expose its
		// invalid input before the browser tries to focus it.
		form.addEventListener('invalid', ({ target }) => {
			const section = target.closest('details');
			if (section && fields.includes(target)) section.open = true;
		}, true);
		form.addEventListener('input', () => fields.forEach((field) => field.setCustomValidity('')));
		form.addEventListener('formdata', ({ formData }) => {
			// Older WooCommerce filter implementations may interpret a blank maximum as zero.
			fields.forEach((field) => {
				if (!field.value) formData.delete(field.name);
			});
		});
		form.addEventListener('submit', (event) => {
			for (const field of fields) {
				field.value = normalizeAmount(field.value);
				if (field.value && !/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(field.value)) {
					event.preventDefault();
					field.setCustomValidity('قیمت را به‌صورت عدد وارد کنید.');
					field.reportValidity();
					return;
				}
			}
			if (min.value && max.value && Number(min.value) > Number(max.value)) {
				event.preventDefault();
				max.setCustomValidity('بیشترین قیمت باید برابر یا بیشتر از کمترین قیمت باشد.');
				max.reportValidity();
			}
		});
	}

	const isVisible = (element) => element.getClientRects().length > 0
		&& getComputedStyle(element).visibility === 'visible';

	const quickViewContainer = '.product-lightbox .product-quick-view-container';
	const quickViewForm = `.mfp-wrap:not(.mfp-removing) ${quickViewContainer} form.cart`;
	const quickViewTrigger = 'a.quick-view[data-prod][aria-haspopup="dialog"]';

	function enhanceQuickView(catalog) {
		let requestedOpener;
		let dialog;
		let wrapper;
		let titleSequence = 0;
		const triggers = () => [...document.querySelectorAll(quickViewTrigger)];

		document.addEventListener('click', ({ target }) => {
			const trigger = target.closest?.(quickViewTrigger);
			if (trigger?.dataset.prod) requestedOpener = trigger;
		}, true);

		if (catalog) {
			document.addEventListener('formdata', ({ target, formData }) => {
				// Only identify the form's origin. Woo still controls submission and
				// sets the success marker only when it generates its own add notice.
				if (target.matches?.(quickViewForm) && target.method === 'post') {
					formData.set('ng_quick_view', '1');
				}
			}, true);
		}

		const update = () => {
			const panel = wrapper?.querySelector(quickViewContainer)?.closest('.product-lightbox') || null;
			if (dialog?.panel === panel || (!dialog && !panel)) return;
			if (dialog) {
				const { wrap, title, generatedId, opener, attrs, close, closeAttrs } = dialog;
				for (const [element, previous] of [[wrap, attrs], [close, closeAttrs]]) {
					if (!element) continue;
					for (const [name, value] of previous) {
						if (value === null) element.removeAttribute(name);
						else element.setAttribute(name, value);
					}
				}
				if (generatedId) title.removeAttribute('id');
				dialog = null;
				// Flatsome's afterClose first focuses the card title. Prefer the
				// actual opener, but don't take focus from a replacement lightbox.
				if (!document.querySelector('.mfp-wrap') && opener?.isConnected && isVisible(opener)) {
					opener.focus({ preventScroll: true });
				}
			}
			if (!panel) return;

			const wrap = panel.closest('.mfp-wrap');
			const close = wrap.querySelector('button.mfp-close');
			const title = panel.querySelector('.product-lightbox-inner h1');
			const opener = (requestedOpener?.getAttribute('aria-expanded') === 'true' && requestedOpener)
				|| triggers().find((trigger) => trigger.getAttribute('aria-expanded') === 'true') || requestedOpener;
			requestedOpener = null;
			const attrs = ['role', 'aria-modal', 'aria-labelledby', 'aria-label']
				.map((name) => [name, wrap.getAttribute(name)]);
			const closeAttrs = close && ['aria-label', 'title'].map((name) => [name, close.getAttribute(name)]);
			const namedByTitle = Boolean(title?.textContent.trim());
			const generatedId = namedByTitle && !title.id;
			wrap.setAttribute('role', 'dialog');
			wrap.setAttribute('aria-modal', 'true');
			if (namedByTitle) {
				if (generatedId) {
					let id;
					do { id = `ng-quick-view-title-${++titleSequence}`; } while (document.getElementById(id));
					title.id = id;
				}
				wrap.setAttribute('aria-labelledby', title.id);
			} else {
				wrap.removeAttribute('aria-labelledby');
				wrap.setAttribute('aria-label', 'مشاهده سریع محصول');
			}
			close?.setAttribute('aria-label', 'بستن نمایش سریع محصول');
			close?.setAttribute('title', 'بستن');
			dialog = { panel, wrap, title, generatedId, opener, attrs, close, closeAttrs };
			if (!wrap.contains(document.activeElement)) wrap.focus({ preventScroll: true });
		};

		document.addEventListener('keydown', (event) => {
			if (event.defaultPrevented) return;
			// Flatsome binds click to an anchor presented as a button.
			if (!dialog && event.key === ' ' && event.target.matches?.(quickViewTrigger)) {
				event.preventDefault();
				if (!event.repeat) event.target.click();
				return;
			}
			if (!dialog || event.key !== 'Tab') return;
			const { wrap } = dialog;
			const stops = [...wrap.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')]
				.filter((element) => element.tabIndex >= 0 && !element.matches(':disabled, input[type="hidden"]')
					&& !element.closest('[inert]') && isVisible(element))
				.sort((a, b) => (a.tabIndex || Infinity) - (b.tabIndex || Infinity));
			const index = stops.indexOf(document.activeElement);
			if (index === -1 || (event.shiftKey ? index === 0 : index === stops.length - 1)) {
				event.preventDefault();
				(stops[event.shiftKey ? stops.length - 1 : 0] || wrap).focus();
			}
		});

		// Magnific still owns opening, Escape, focusin containment and teardown.
		// The parent prepends its wrapper to the body. Watch only wrapper
		// insert/remove there; content replacements are scoped to that wrapper.
		const contents = new MutationObserver(update);
		const syncWrapper = () => {
			const next = document.querySelector('body > .mfp-wrap');
			if (next === wrapper) return;
			contents.disconnect();
			wrapper = next;
			if (wrapper) contents.observe(wrapper, { childList: true, subtree: true });
			update();
		};
		new MutationObserver((records) => {
			if (records.some(({ addedNodes, removedNodes }) =>
				[...addedNodes, ...removedNodes].some((node) => node.matches?.('.mfp-wrap')))) syncWrapper();
		}).observe(document.body, { childList: true });
		syncWrapper();
	}

	function enhanceCartNotice(singleProduct, catalog) {
		const main = document.querySelector('#main');
		if (!main) return;

		const basket = document.querySelector('.ng-product-basket[href]');
		const cartURL = (href) => {
			if (typeof href !== 'string' || !href.trim() || href.trim().startsWith('#')) return null;
			try {
				const url = new URL(href, document.baseURI);
				if (url.origin === location.origin && /^https?:$/.test(url.protocol)) {
					return url.pathname.replace(/\/+$/, '') + url.search;
				}
			} catch {
				// Leave notices with invalid destinations inline.
			}
			return null;
		};
		const cartHref = basket?.href || window.wc_add_to_cart_params?.cart_url || '';
		const cart = cartURL(cartHref);
		const scope = main.closest('#wrapper') || document.body;
		const seen = new WeakSet();
		let dismissCurrent;

		const showNotice = (source) => {
			const matches = [];
			// Flatsome calls wc_print_notices on flatsome_after_header BEFORE #main.
			// A Quick View AJAX event must not consume a different inline notice.
			const notices = source === 'quick-view-ajax' ? [] : scope.querySelectorAll('.woocommerce-message:not(.ng-cart-popup)');
			for (const notice of notices) {
				if (seen.has(notice)) continue;
				seen.add(notice);
				if (notice.matches('.woocommerce-error, .woocommerce-info') || notice.closest('.mfp-wrap')
					|| !isVisible(notice)) continue;

				const link = notice.querySelector('.message-container a.button.wc-forward[href]');
				if (!link?.getAttribute('href')?.trim()) continue;
				if (!singleProduct && !link.classList.contains('ng-quick-view-success-link')) continue;
				const destination = cartURL(link.getAttribute('href'));
				if (destination === null || (cart !== null && destination !== cart)) continue;

				const container = link.closest('.message-container');
				if (notice.querySelectorAll('a, button, input, select, textarea, [role="button"]').length !== 1) continue;
				const copy = container.cloneNode(true);
				copy.querySelector('a.button.wc-forward[href]').remove();
				const text = copy.textContent.trim();
				// A cart link alone isn't proof of an add (e.g. custom informational notices).
				const message = text.replace(/[\s‌]+/g, ' ');
				if (!singleProduct || link.classList.contains('ng-cart-success-link')
					|| /\b(?:has|have) been added to your cart\b/i.test(message)
					|| /به سبد(?: خرید(?:تان)?)?(?: شما)? (?:اضافه|افزوده) (?:شد|گردید)/.test(message)) {
					matches.push({ notice, container, link, text });
				}
			}
			// Flatsome's AJAX extension only inserts error HTML, not success HTML.
			// Only a confirmed event on the current form can create this fallback.
			if (!matches.length && source && cart !== null) {
				const notice = document.createElement('div');
				notice.className = 'woocommerce-message';
				const container = document.createElement('div');
				container.className = 'message-container';
				const link = document.createElement('a');
				link.className = 'button wc-forward';
				link.href = cartHref;
				matches.push({ notice, container, link, text: 'محصول به سبد خرید شما اضافه شد.' });
			}
			// Don't guess which notice to promote if extensions supplied more than one candidate.
			if (matches.length !== 1) return;

			dismissCurrent?.();
			const { notice, container, link, text } = matches[0];
			const wrapper = notice.parentElement;
			const status = document.createElement('p');
			status.className = 'ng-cart-popup-status';
			status.setAttribute('role', 'status');
			status.setAttribute('dir', 'auto');

			const close = document.createElement('button');
			close.type = 'button';
			close.className = 'ng-cart-popup-close';
			close.setAttribute('aria-label', 'بستن پیام افزودن به سبد خرید');
			close.textContent = '×';
			link.textContent = 'مشاهده سبد خرید';
			link.removeAttribute('aria-label');

			// Keep the real Woo link (and its href/handlers), but announce only the message text.
			notice.classList.add('ng-cart-popup');
			notice.setAttribute('dir', 'rtl');
			notice.removeAttribute('role');
			notice.removeAttribute('aria-live');
			container.removeAttribute('role');
			container.removeAttribute('aria-live');
			container.replaceChildren(status, link, close);
			notice.replaceChildren(container);
			document.body.append(notice);
			if (wrapper?.matches('.woocommerce-notices-wrapper') && !wrapper.children.length && !wrapper.textContent.trim()) {
				for (const node of [...wrapper.childNodes]) {
					if (node.nodeType === Node.TEXT_NODE) node.remove();
				}
				wrapper.classList.add('ng-cart-popup-empty');
			}

			const chrome = ['#wpadminbar', '#header', '#header .header-wrapper', '.ng-product-subhead']
				.map((selector) => document.querySelector(selector)).filter(Boolean);
			let frame = 0;
			const position = () => {
				frame = 0;
				let bottom = 0;
				for (const bar of chrome) {
					const rect = bar.getBoundingClientRect();
					if (rect.height && (!bar.matches('.ng-product-subhead') || rect.top <= bottom + 2)) {
						bottom = Math.max(bottom, rect.bottom);
					}
				}
				notice.style.setProperty('--ng-cart-popup-top', `${Math.ceil(bottom)}px`);
			};
			const reposition = () => {
				if (!frame) frame = requestAnimationFrame(position);
			};
			position();
			window.addEventListener('scroll', reposition, { passive: true });
			window.addEventListener('resize', reposition);
			const resizeObserver = 'ResizeObserver' in window ? new ResizeObserver(reposition) : null;
			if (resizeObserver) chrome.forEach((bar) => resizeObserver.observe(bar));

			// Announce after insertion even when the browser throttles animation frames.
			const announcement = setTimeout(() => { status.textContent = text; }, 0);
			let remaining = 7000;
			let timer = null;
			let started;
			let hovered = notice.matches(':hover') && window.matchMedia('(any-hover: hover)').matches;
			let focused = notice.contains(document.activeElement);
			let previousFocus = document.activeElement;
			const updateTimer = () => {
				if (dismissCurrent !== dismiss) return;
				if (hovered || focused) {
					if (timer !== null) {
						clearTimeout(timer);
						remaining -= performance.now() - started;
						timer = null;
					}
				} else if (timer === null) {
					started = performance.now();
					timer = setTimeout(dismiss, Math.max(0, remaining));
				}
			};
			const escape = (event) => {
				if (event.key === 'Escape' && !event.defaultPrevented
					&& !document.querySelector('.mfp-wrap, [aria-modal="true"]')) dismiss();
			};
			function dismiss() {
				if (dismissCurrent !== dismiss) return;
				dismissCurrent = null;
				const restore = notice.contains(document.activeElement) && previousFocus instanceof HTMLElement;
				clearTimeout(timer);
				cancelAnimationFrame(frame);
				clearTimeout(announcement);
				resizeObserver?.disconnect();
				window.removeEventListener('scroll', reposition);
				window.removeEventListener('resize', reposition);
				document.removeEventListener('keydown', escape);
				notice.remove();
				if (restore && previousFocus !== document.body && previousFocus.isConnected) {
					previousFocus.focus({ preventScroll: true });
				}
			}
			dismissCurrent = dismiss;
			close.addEventListener('click', dismiss);
			document.addEventListener('keydown', escape);
			notice.addEventListener('pointerenter', ({ pointerType }) => {
				if (pointerType === 'touch') return;
				hovered = true;
				updateTimer();
			});
			notice.addEventListener('pointerleave', ({ pointerType }) => {
				if (pointerType === 'touch') return;
				hovered = false;
				updateTimer();
			});
			notice.addEventListener('focusin', ({ relatedTarget }) => {
				if (relatedTarget && !notice.contains(relatedTarget)) previousFocus = relatedTarget;
				focused = true;
				updateTimer();
			});
			notice.addEventListener('focusout', ({ relatedTarget }) => {
				focused = notice.contains(relatedTarget);
				updateTimer();
			});
			updateTimer();
			return true;
		};

		showNotice(); // Native Woo POST reloads the page with a server-rendered notice.
		const form = singleProduct && main.querySelector('.product-main form.cart, .product-summary form.cart, .entry-summary form.cart');
		if (window.jQuery && (form || catalog)) {
			let quickViewPending = false;
			window.jQuery(document.body).on('added_to_cart.ngCommerceNotice', (event, fragments, cartHash, $button) => {
				const button = $button?.[0];
				if (!(button instanceof HTMLElement) || !button.matches('.single_add_to_cart_button')) return;
				if (form && button.closest('form.cart') === form) {
					requestAnimationFrame(() => showNotice('product-ajax'));
				} else if (catalog && !quickViewPending && button.isConnected && button.closest(quickViewForm)
					&& typeof cartHash === 'string' && cartHash && fragments && typeof fragments === 'object'
					&& !Array.isArray(fragments) && Object.keys(fragments).length) {
					const wrap = button.closest('.mfp-wrap');
					quickViewPending = true;
					requestAnimationFrame(() => {
						quickViewPending = false;
						// Expose the basket action without changing native dialog or form handlers.
						if (showNotice('quick-view-ajax') && wrap.isConnected && button.closest(quickViewForm)) {
							wrap.querySelector('button.mfp-close')?.click();
						}
					});
				}
			});
		}
	}

	function enhanceProduct() {
		// Woo updates the bounds before this event bubbles. Don't carry a
		// higher minimum over when switching back to a single-unit option.
		if (window.jQuery) {
			window.jQuery(document).on('found_variation.ngCommerce', 'form.variations_form', function () {
				const qty = this.querySelector('input.ng-product-quantity');
				if (!qty) return;
				const min = Number(qty.min), max = Number(qty.max);
				const value = min > 0 ? min : (max > 0 && max < 1 ? max : 1);
				if (Number(qty.value) !== value) window.jQuery(qty).val(value).trigger('change');
			});
		}
		const nativeSubmit = document.querySelector('.product-main form.cart button.single_add_to_cart_button');
		const bag = document.querySelector('.ng-mobile-buy .ng-i-bag');
		if (nativeSubmit && bag && !nativeSubmit.querySelector('svg,i')) nativeSubmit.prepend(bag.cloneNode(true));
		const mobile = window.matchMedia('(max-width: 849px)');
		const slot = document.querySelector('.ng-product-subhead-wishlist');
		const galleryWish = document.querySelector('.product-gallery .ng-commerce-wishlist, .product-main .woocommerce-product-gallery .ng-commerce-wishlist');
		if (slot && galleryWish) {
			// Move the same YITH control and handlers, never render a second instance.
			const origin = galleryWish.parentElement;
			const anchor = document.createComment('Noghravi wishlist position');
			origin.insertBefore(anchor, galleryWish);
			const positionWishlist = () => {
				if (mobile.matches) slot.append(galleryWish);
				else anchor.after(galleryWish);
			};
			positionWishlist();
			mobile.addEventListener('change', positionWishlist);

			// YITH automatic placement can duplicate the gallery shortcode.
			// Hide only the matching single-product action, never a different
			// product or a fallback when the theme's heart is unavailable.
			const summary = document.querySelector('.product-main .product-summary');
			if (summary) {
				const single = '.yith-wcwl-add-to-wishlist--single';
				const sync = () => {
					const primary = galleryWish.querySelector(single);
					const id = primary && [...primary.classList].find(name => /^add-to-wishlist-\d+$/.test(name));
					const available = id && galleryWish.querySelector('.wishlist-button')?.offsetWidth
						&& primary.querySelector('a[href], button:not(:disabled)');
					for (const extra of summary.querySelectorAll(`:scope > ${single}`)) {
						extra.classList.toggle('ng-duplicate-wish', Boolean(available && extra.classList.contains(id)));
					}
				};
				const changes = new MutationObserver(sync);
				changes.observe(summary, { childList: true });
				changes.observe(galleryWish, { childList: true, subtree: true });
				mobile.addEventListener('change', sync);
				sync();
			}
		}

		const bar = document.querySelector('.ng-mobile-buy');
		if (!bar || !('IntersectionObserver' in window)) return;

		const product = bar.closest('.product');
		const form = product && product.querySelector('.product-main form.cart, .product-summary form.cart, .entry-summary form.cart');
		const nativeButton = form && form.querySelector('button.single_add_to_cart_button[type="submit"]');
		if (!nativeButton) return;

		const button = bar.querySelector('.ng-mobile-buy-button');
		const label = bar.querySelector('.ng-mobile-buy-label');
		const base = bar.querySelector('.ng-mobile-buy-base');
		const variation = bar.querySelector('.ng-mobile-buy-variation');
		const variable = bar.dataset.type === 'variable';
		const controls = () => Array.from(form.querySelectorAll('input:not([type="hidden"]), select, textarea, button, [contenteditable="true"]'))
			.filter((control) => control !== nativeButton && !control.disabled && isVisible(control));
		const canBuyDirect = () => !variable && controls().length === 0;
		let formInView = true;

		const update = () => {
			const direct = canBuyDirect();
			label.textContent = variable ? 'انتخاب گزینه‌ها' : direct ? 'افزودن به سبد' : 'گزینه‌های خرید';
			button.disabled = direct && (nativeButton.disabled || nativeButton.classList.contains('disabled') ||
				nativeButton.classList.contains('loading') || nativeButton.getAttribute('aria-disabled') === 'true');
			const available = isVisible(nativeButton) || (variable && controls().length > 0);
			bar.hidden = !mobile.matches || formInView || !available;
			document.body.classList.toggle('ng-mobile-buy-visible', !bar.hidden);
		};

		button.addEventListener('click', () => {
			if (canBuyDirect()) {
				nativeButton.click();
				return;
			}
			const available = controls();
			const target = available.find((control) => control.matches('select, input:not([type="button"]):not([type="submit"]), textarea'))
				|| available[0] || nativeButton;
			target.focus({ preventScroll: true });
			target.scrollIntoView({ block: 'center' });
		});

		new IntersectionObserver(([entry]) => {
			formInView = entry.isIntersecting;
			update();
		}, { rootMargin: '0px 0px -84px 0px' }).observe(form);

		new MutationObserver(() => {
			if (variable) {
				const price = form.querySelector('.woocommerce-variation-price > .price');
				const markup = price ? price.innerHTML : '';
				if (variation.innerHTML !== markup) variation.innerHTML = markup;
				variation.hidden = !markup;
				base.hidden = !!markup;
			}
			update();
		}).observe(form, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'disabled', 'aria-disabled', 'hidden', 'type'] });

		mobile.addEventListener('change', update);
		document.addEventListener('focusin', ({ target }) => {
			if (bar.hidden || bar.contains(target) || target.closest('.ng-cart-popup')) return;
			const bounds = bar.getBoundingClientRect();
			const focus = target.getBoundingClientRect();
			if (focus.top < window.innerHeight && focus.bottom > bounds.top) {
				target.scrollIntoView({ block: 'center' });
			}
		});
	}

	function ready() {
		if (!document.body.classList.contains('ng-site')) return;
		// In YITH PHP-template mode some responses update the count but omit
		// the table fragment. Re-read the canonical list, never replay a POST.
		if (window.jQuery && document.querySelector('.cart.wishlist_table')) {
			window.jQuery('body').on('removed_from_wishlist.ng', (event, link, row) => {
				const item = row?.[0];
				if (item?.isConnected && item.closest('.cart.wishlist_table') && !location.search) {
					location.replace(location.href.split('#')[0]);
				}
			});
		}
		enhanceFilters();
		const singleProduct = document.body.classList.contains('single-product');
		const catalog = document.body.classList.contains('ng-catalog');
		enhanceQuickView(catalog);
		if (singleProduct || catalog) enhanceCartNotice(singleProduct, catalog);
		if (singleProduct) {
			enhanceProduct();
		}
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
	else ready();
})();
