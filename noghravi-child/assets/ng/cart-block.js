/* Read Woo's resolved cart. Never infer money from a visible prefix or change the store. */
(() => {
	'use strict';
	const store = 'wc/store/cart';
	const data = window.wp?.data;
	if (!data?.select || !data.subscribe) return;
	const fa = document.documentElement.matches(':lang(fa)');
	const digits = value => String(value).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
	const amount = '.wc-block-formatted-money-amount, .wc-block-components-formatted-money-amount';
	const rowSelector = '.wc-block-cart-items__row';
	const keyClass = key => typeof key === 'string' && /^[a-z0-9_-]+$/i.test(key) ? 'ng-line-' + key : '';
	// Identify variations and identical product URLs without relying on row order.
	window.wc?.blocksCheckout?.registerCheckoutFilters?.('noghravi/cart-row', {
		cartItemClass(original, extensions, args) {
			const name = args?.context === 'cart' && keyClass(args.cartItem?.key);
			return name ? `${original} ${name}`.trim() : original;
		}
	});

	let previousCount;
	const status = document.createElement('span');
	status.className = 'screen-reader-text';
	status.setAttribute('role', 'status');
	status.setAttribute('aria-atomic', 'true');
	function updateBadges(count) {
		if (!Number.isSafeInteger(count) || count < 0) return;
		const text = count > 0 ? digits(count) : '';
		const label = count ? `سبد خرید، ${text} کالا` : 'سبد خرید خالی است';
		for (const badge of document.querySelectorAll('b.ng-cart-count')) {
			badge.removeAttribute('aria-live');
			badge.closest('a')?.setAttribute('aria-label', label);
			if (badge.textContent !== text) badge.textContent = text;
		}
		if (previousCount !== undefined && count !== previousCount) status.textContent = label;
		previousCount = count;
	}

	// Store API amounts are strings in currency minor units. Keep the digits
	// exact, including subunits; never parse a localized price with parseInt.
	const integer = value => typeof value === 'string' && /^\d+$/.test(value);
	function format(value, currency) {
		const scale = currency?.currency_minor_unit;
		if (!integer(value) || !Number.isInteger(scale) || scale < 0 || scale > 12) return '';
		const raw = value.padStart(scale + 1, '0');
		const split = raw.length - scale;
		const whole = raw.slice(0, split).replace(/^0+(?=\d)/, '');
		const fraction = scale ? '٫' + raw.slice(split) : '';
		return whole.replace(/\B(?=(\d{3})+(?!\d))/g, '٬') + fraction;
	}

	function showAmount(element, value, currency) {
		const full = format(value, currency);
		const symbol = currency?.currency_symbol?.trim();
		if (!element || !full || !symbol || !element.textContent.includes(symbol)
			|| /[-−%٪]/.test(element.textContent)) return;
		// Keep Woo's own currency element, bidi markup, and any surrounding
		// extension copy. Only a single unambiguous numeric text run is eligible.
		const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
		const numeric = /[0-9۰-۹٠-٩]+(?:[.,٬٫،\s\u200e\u200f]+[0-9۰-۹٠-٩]+)*/gu;
		let target;
		while (walker.nextNode()) {
			const node = walker.currentNode;
			const matches = node.data.match(numeric);
			if (!matches) continue;
			if (target || matches.length !== 1) return;
			// Don't replace a different currency conversion, shorten a full
			// display, or touch any amount unrelated to the expected groups.
			const seen = matches[0].replace(/[۰-۹٠-٩]/g, d => d.charCodeAt(0) & 15).replace(/\D/g, '');
			const groups = full.split('٫')[0].split('٬');
			if (seen !== full.replace(/\D/g, '') && !(groups.length > 1 && seen === groups[0])) return;
			target = node;
		}
		if (!target) return;
		const next = target.data.replace(numeric, full);
		if (target.data !== next) target.data = next;
	}

	function matchItem(row, items) {
		const tagged = Array.from(row.classList).find(name => name.startsWith('ng-line-'));
		if (tagged) return items.find(item => keyClass(item.key) === tagged);
		// Older blocks can render before checkout filters are registered.
		const link = row.querySelector('.wc-block-cart-item__image a, a.wc-block-components-product-name');
		if (!link) return null;
		const matches = items.filter(item => item.permalink === link.href);
		return matches.length === 1 ? matches[0] : null;
	}

	function updateAmounts(block, cart) {
		const {items, totals} = cart;
		if (!fa || !totals?.currency_code || !items.length) return;
		const total = block.querySelector('.wc-block-components-totals-footer-item .wc-block-components-totals-item__value');
		if (total) showAmount(total.matches(amount) ? total : total.querySelector(amount), totals.total_price, totals);
		for (const row of block.querySelectorAll(rowSelector)) {
			const item = matchItem(row, items);
			if (!item || item.prices?.currency_code !== totals.currency_code || item.totals?.currency_code !== totals.currency_code) continue;
			const qty = row.querySelector('.wc-block-components-quantity-selector__input');
			if (qty && Number(qty.value) !== item.quantity) continue;
			const prices = row.querySelector('.wc-block-cart-item__prices .wc-block-components-product-price');
			for (const price of prices?.querySelectorAll(amount) || []) {
				const regular = price.closest('del, .wc-block-components-product-price__regular');
				showAmount(price, regular ? item.prices.regular_price : item.prices.price, item.prices);
			}
			// Mirror Woo's line subtotal (before coupons), including the exact
			// server-provided line tax only when the cart displays inclusive prices.
			const line = item.totals;
			let value = line.line_subtotal;
			if (window.ngCartDisplay?.includingTax === 'yes') {
				if (!integer(value) || !integer(line.line_subtotal_tax)) continue;
				value = String(BigInt(value) + BigInt(line.line_subtotal_tax));
			}
			const productPrice = row.querySelector('.wc-block-cart-item__total .wc-block-components-product-price');
			showAmount(productPrice?.querySelector(amount), value, line);
		}
	}

	function start() {
		const block = document.querySelector('.wp-block-woocommerce-cart');
		if (!block) return;
		document.body.append(status);
		let queued = false;
		function render() {
			queued = false;
			const selectors = data.select(store);
			if (!selectors?.getCartData || selectors.isCartDataStale?.() || selectors.hasPendingItemsOperations?.()) return;
			if (selectors.hasFinishedResolution && !selectors.hasFinishedResolution('getCartData', [])) return;
			if (selectors.hasResolutionFailed?.('getCartData', [])) return;
			const cart = selectors.getCartData();
			if (!Array.isArray(cart?.items)) return;
			const qty = cart.items.reduce((sum, item) => sum + item.quantity, 0);
			if (qty !== cart.itemsCount) return;
			updateBadges(qty);
			updateAmounts(block, cart);
		}
		function queue() {
			if (queued) return;
			queued = true;
			setTimeout(render, 0);
		}
		data.subscribe(queue, store);
		// React may commit the row after the data change; cart fragments may
		// replace header nodes after that. Reconcile both using the same snapshot.
		new MutationObserver(queue).observe(block, {subtree:true, childList:true, characterData:true});
		window.jQuery?.(document.body).on('wc_fragments_loaded.ngBadge wc_fragments_refreshed.ngBadge', queue);
		window.addEventListener('pageshow', queue);
		queue();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
	else start();
})();
