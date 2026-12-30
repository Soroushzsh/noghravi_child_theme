(() => {
	'use strict';
	// Tidy only displayed thousands groups. Keep API values, forms and decimal marks intact.
	function compactPrices() {
		const format = window.ngPriceFormat;
		if (!format && !document.documentElement.matches(':lang(fa)')) return;
		const decimal = String(format?.decimal ?? '.').trim();
		if (decimal === '٬') return;
		const amount = '.woocommerce-Price-amount, .wc-block-formatted-money-amount, .wc-block-components-formatted-money-amount, .wc-block-grid__product-price .amount';
		const digit = '[0-9۰-۹٠-٩]';
		// Localizers can substitute an Arabic comma or insert bidi marks and
		// nonbreaking spaces after Woo has formatted the number. Match actual
		// grouping in the DOM, not just the saved thousands character.
		const gap = '[\\s\\u061c\\u200b-\\u200f\\u202a-\\u202e\\u2060\\u2066-\\u2069]*';
		const groups = new RegExp(`(${digit})${gap}([,،٬])${gap}(?=${digit}{3}(?!${digit}))`, 'gu');
		// Some zero-decimal stores use ", " for groups and "," for decimals.
		// Only accept the full spaced pattern, never a bare ambiguous decimal.
		const spacedGroup = String(format?.places) === '0' && decimal === ','
			&& /^,\s+$/u.test(format.group);
		const spacedInteger = new RegExp(`^${gap}${digit}{1,3}(?:,\\s${gap}${digit}{3})+${gap}(?:تومان|ریال)?${gap}$`, 'u');
		function tidy(node) {
			if (node.parentElement?.closest('input,textarea,script,style,[contenteditable]')) return;
			const integer = spacedGroup && spacedInteger.test(node.data);
			const compact = node.data.replace(groups, (original, last, separator) =>
				separator === decimal && !integer ? original : last + '٬');
			if (compact !== node.data) node.data = compact;
		}
		function scan(element) {
			const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
			while (walker.nextNode()) tidy(walker.currentNode);
		}
		document.querySelectorAll(amount).forEach(scan);
		// WC replaces fragments on variation changes and updates text in block carts.
		new MutationObserver(records => {
			for (const record of records) {
				if (record.type === 'characterData') {
					if (record.target.parentElement?.closest(amount)) tidy(record.target);
					continue;
				}
				for (const node of record.addedNodes) {
					if (node.nodeType === Node.ELEMENT_NODE) {
						if (node.closest(amount)) scan(node);
						else node.querySelectorAll(amount).forEach(scan);
					} else if (node.nodeType === Node.TEXT_NODE && node.parentElement?.closest(amount)) tidy(node);
				}
			}
		}).observe(document.body, {subtree:true, childList:true, characterData:true});
	}
	compactPrices();
	// Preserve injected footer HTML and trust seals. Only collapse an empty
	// parent copyright bar whose markup contains whitespace and wrappers.
	const footer = document.querySelector('.ng-foot ~ .absolute-footer');
	if (footer && !footer.textContent.trim() && !footer.querySelector(':not(div)')) {
		footer.classList.add('ng-empty-footer');
	}
	if (window.ngOrnaments) {
		const decorate = (selector, icon) => {
			const target = document.querySelector('.ng-home '+selector);
			// Static theme SVG only; labels and links remain native Builder content.
			if (target && window.ngOrnaments[icon]) target.insertAdjacentHTML('afterbegin', window.ngOrnaments[icon]);
		};
		decorate('.ng-products--new .section-title-main','spark');
		decorate('.ng-collections .section-title-main','gem');
		decorate('.ng-products--best .section-title-main','fire');
		['gem','truck','gift','headset'].forEach((icon,i) => decorate(`.ng-services>.col:nth-child(${i+1}) p`,icon));
	}
	function setupBrowse() {
		const dialog = document.getElementById('ng-browse');
		const trigger = document.querySelector('.ng-menu [data-ng-open]');
		if (!dialog?.showModal || !trigger) return;
		const desktop = matchMedia('(min-width:850px)');
		const shade = document.querySelector('.ng-browse-shade');
		const tabs = Array.from(dialog.querySelectorAll('[role=tab]'));
		const panes = dialog.querySelector('.ng-panes');
		const panel = tab => document.getElementById(tab.getAttribute('aria-controls'));
		let selected = tabs[0];
		let opener, dismiss, switchTab, clicked;

		function select(tab) {
			clearTimeout(switchTab);
			if (selected === tab) return;
			selected.tabIndex = -1;
			selected.setAttribute('aria-selected', 'false');
			panel(selected).hidden = true;
			selected = tab;
			tab.tabIndex = 0;
			tab.setAttribute('aria-selected', 'true');
			panel(tab).hidden = false;
			panes.scrollTop = 0;
		}
		tabs.forEach((tab, index) => {
			tab.addEventListener('click', () => select(tab));
			tab.addEventListener('focus', () => select(tab));
			tab.addEventListener('pointerenter', event => {
				if (desktop.matches && event.pointerType === 'mouse' && !panes.contains(document.activeElement)) {
					// Brief delay lets the pointer cross other rows toward the links.
					switchTab = setTimeout(() => select(tab), 105);
				}
			});
			tab.addEventListener('pointerleave', () => clearTimeout(switchTab));
			tab.addEventListener('keydown', event => {
				const move = {ArrowDown:index + 1, ArrowUp:index - 1, Home:0, End:tabs.length - 1};
				if (Object.hasOwn(move, event.key)) {
					event.preventDefault();
					tabs[(move[event.key] + tabs.length) % tabs.length].focus();
				} else if (event.key === 'ArrowLeft') {
					event.preventDefault();
					panel(tab).querySelector('a')?.focus();
				}
			});
		});
		function position() {
			if (!desktop.matches || !dialog.open) return;
			const rect = trigger.closest('.ng-menu').getBoundingClientRect();
			dialog.style.setProperty('--ng-top', `${Math.round(rect.bottom)}px`);
			dialog.style.setProperty('--ng-right', `${Math.round(document.documentElement.clientWidth - rect.right)}px`);
		}
		function close(restoreFocus) {
			clearTimeout(dismiss);
			clearTimeout(switchTab);
			if (!dialog.open) return;
			dialog.close();
			clicked = false;
			shade.hidden = true;
			opener.setAttribute('aria-expanded', 'false');
			if (restoreFocus && opener.getClientRects().length) opener.focus({preventScroll:true});
		}
		function open(link, focus) {
			clearTimeout(dismiss);
			if (!dialog.open) {
				opener = link;
				link.setAttribute('aria-expanded', 'true');
				if (desktop.matches) {
					// Non-modal flyout: a mouse hover must not move keyboard focus.
					dialog.setAttribute('open', '');
					shade.hidden = false;
					position();
				} else {
					dialog.showModal();
				}
			}
			if (focus) {
				clicked = true;
				selected.focus();
			}
		}
		document.querySelectorAll('[data-ng-open]').forEach(link => {
			link.setAttribute('aria-controls', dialog.id);
			link.setAttribute('aria-expanded', 'false');
			link.addEventListener('click', event => {
				if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
				event.preventDefault();
				if (dialog.open && clicked) close(true);
				else open(link, true);
			});
		});
		trigger.addEventListener('keydown', event => {
			if (event.key === 'ArrowDown' || event.key === ' ' || (dialog.open && event.key === 'Tab' && !event.shiftKey)) {
				event.preventDefault();
				open(trigger, true);
			}
		});
		trigger.addEventListener('pointerenter', event => {
			if (desktop.matches && event.pointerType === 'mouse') open(trigger, false);
		});
		dialog.addEventListener('pointerenter', () => clearTimeout(dismiss));
		for (const element of [trigger, dialog]) {
			element.addEventListener('pointerleave', event => {
				if (!desktop.matches || event.pointerType !== 'mouse') return;
				dismiss = setTimeout(() => {
					if (!dialog.querySelector(':focus-visible') && !dialog.matches(':hover') && !trigger.matches(':hover')) close(false);
				}, 220);
			});
		}
		dialog.addEventListener('click', event => {
			if (event.target.closest('a')) close(false);
			else if (event.target.closest('[data-ng-close]')) close(true);
			else if (event.target === dialog) {
				const rect = dialog.getBoundingClientRect();
				if (event.clientX < rect.left || event.clientX > rect.right ||
					event.clientY < rect.top || event.clientY > rect.bottom) close(true);
			}
		});
		dialog.addEventListener('cancel', event => { event.preventDefault(); close(true); });
		document.addEventListener('keydown', event => {
			if (!dialog.open || !desktop.matches) return;
			if (event.key === 'Escape') {
				event.preventDefault();
				close(dialog.contains(document.activeElement));
			} else if (event.key === 'Tab' && event.shiftKey && event.target === dialog.querySelector('a')) {
				event.preventDefault();
				close(true);
			} else if (event.key === 'ArrowRight' && panes.contains(event.target)) {
				event.preventDefault();
				selected.focus();
			}
		});
		function outside(event) {
			if (desktop.matches && dialog.open && !dialog.contains(event.target) && !trigger.contains(event.target)) close(false);
		}
		document.addEventListener('focusin', outside);
		document.addEventListener('pointerdown', outside);
		desktop.addEventListener('change', () => close(false));
		window.addEventListener('resize', position);
		window.addEventListener('pagehide', () => close(false));
	}
	setupBrowse();

	// Use the parent integration's count, not the number of loaded product cards.
	const badge = document.querySelector('.ng-wish-count');
	if (badge && window.ngWishlist) {
		const source = document.querySelector('.ng-wish-source');
		const display = count => {
			if (Number.isInteger(count) && count >= 0) badge.textContent = count ? count.toLocaleString('fa-IR') : '';
		};
		new MutationObserver(() => display(Number(source.dataset.iconLabel || 0)))
			.observe(source, {attributes:true, attributeFilter:['data-icon-label']});
		let sequence = 0;
		const refresh = async () => {
			const request = ++sequence;
			try {
				const response = await fetch(window.ngWishlist.url, {cache:'no-store', credentials:'same-origin'});
				if (!response.ok) return;
				const count = Number(await response.json());
				if (request === sequence) display(count);
			} catch { /* Leave the server-rendered count if offline. */ }
		};
		window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
	}
})();
