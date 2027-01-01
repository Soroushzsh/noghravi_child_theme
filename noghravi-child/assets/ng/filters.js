/* Enhance only the classic Flatsome sidebar. Keep the native drawer, links,
 * widget handlers and WooCommerce GET form; no client-side product filtering. */
(() => {
	'use strict';

	const displayedPrices = new WeakMap();
	const persianDigits = value => value.replace(/\d/g, n => '۰۱۲۳۴۵۶۷۸۹'[n]);

	function parsePrice(raw) {
		const value = raw.trim()
			.replace(/[۰-۹٠-٩]/g, digit => String(digit.charCodeAt(0) & 15))
			.replace(/٫/g, '.').replace(/٬/g, ',');
		if (!/^(?:(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d*)?|\.\d+)$/.test(value)) return null;
		return value.replace(/,/g, '');
	}

	function editablePrice(field) {
		const price = displayedPrices.get(field);
		return price?.display === field.value ? price.raw : field.value;
	}

	function showPrice(field) {
		if (document.activeElement === field) return;
		const raw = editablePrice(field);
		const value = parsePrice(raw);
		if (value === null) return;
		const [whole, fraction] = value.split('.');
		const display = amount(whole) + (fraction === undefined ? '' : `٫${persianDigits(fraction)}`);
		if (display === field.value || (field.maxLength >= 0
			&& Math.max(raw.length, display.length) > field.maxLength)) return;
		displayedPrices.set(field, { raw, display });
		field.value = display;
	}

	function enhancePriceFields(form, fields) {
		for (const field of fields) {
			field.addEventListener('focus', () => {
				const raw = editablePrice(field);
				if (raw !== field.value) field.value = raw;
				displayedPrices.delete(field);
			});
			field.addEventListener('input', () => displayedPrices.delete(field));
			field.addEventListener('blur', () => showPrice(field));
			showPrice(field);
		}
		// Commerce still validates and normalizes on submit. FormData can also
		// be constructed without submit; never serialize our display formatting.
		form.addEventListener('formdata', ({ formData }) => {
			for (const field of fields) {
				const raw = editablePrice(field);
				if (raw !== field.value && formData.has(field.name)) formData.set(field.name, raw);
			}
		});
		form.addEventListener('submit', event => {
			// A rejected submission stays on this page. Keep unfocused prices readable.
			if (event.defaultPrevented) fields.forEach(showPrice);
		});
	}

	function ngCatalogRange(form, widget) {
		const fieldset = form?.querySelector('fieldset.ng-price-filter');
		if (!fieldset) return false;
		if (fieldset.querySelector(':scope > .ng-range')) return true;

		const fields = ['min_price', 'max_price'].map(name => fieldset.querySelector(`input[name="${name}"]`));
		const bounds = widget?.querySelector('.price_slider_amount[data-step]');
		const integer = raw => /^\d+$/.test(raw || '') && Number.isSafeInteger(Number(raw)) ? BigInt(raw) : null;
		const min = integer(bounds?.querySelector('input[name="min_price"][data-min]')?.dataset.min);
		const max = integer(bounds?.querySelector('input[name="max_price"][data-max]')?.dataset.max);
		const step = integer(bounds?.dataset.step);
		if (fields.some(field => field?.type !== 'text') || min === null || max === null || step === null
			|| step === 0n || min >= max || (max - min) % step !== 0n) return false;

		const range = element('div', 'ng-range');
		range.dir = 'ltr';
		const thumbs = ['کمترین قیمت', 'بیشترین قیمت'].map(label => {
			const thumb = document.createElement('input');
			thumb.type = 'range';
			thumb.min = String(min);
			thumb.max = String(max);
			thumb.step = String(step);
			thumb.setAttribute('aria-label', label);
			range.append(thumb);
			return thumb;
		});

		// Project text onto the integer grid without rounding the stored amounts.
		const manual = (index, roundUp) => {
			const value = parsePrice(fields[index].value);
			if (value === null) return null;
			const [whole, fraction = ''] = value.split('.');
			return BigInt(whole || '0') + (roundUp && /[1-9]/.test(fraction) ? 1n : 0n);
		};
		const project = (value, roundUp) => {
			if (value <= min) return min;
			if (value >= max) return max;
			return min + ((value - min + (roundUp ? step - 1n : 0n)) / step) * step;
		};

		let positions;
		const sync = () => {
			const low = project(manual(0, false) ?? min, false);
			const high = project(manual(1, true) ?? max, true);
			positions = [low, high < low ? low : high];
			thumbs.forEach((thumb, index) => {
				const value = positions[index];
				thumb.value = String(value);
				thumb.setAttribute('aria-valuetext', amount(thumb.value));
				range.style.setProperty(index ? '--high' : '--low', `${Number(value - min) / Number(max - min) * 100}%`);
			});
			// At the right endpoint only the lower thumb can move away from a tie.
			thumbs[0].style.zIndex = low === max ? '2' : '';
		};
		thumbs.forEach((thumb, index) => {
			fields[index].addEventListener('input', sync);
			thumb.addEventListener('input', () => {
				let next = BigInt(thumb.value);
				const other = manual(1 - index, Boolean(index));
				if (other !== null) {
					if (index && next < other && other <= max) next = project(other, true);
					if (!index && next > other && other >= min) next = project(other, false);
				}
				if (next !== positions[index] && (other === null || (index ? next >= other : next <= other))) {
					fields[index].value = String(next);
					fields[index].dispatchEvent(new Event('input', { bubbles: true }));
					showPrice(fields[index]);
				} else {
					sync();
				}
			});
		});
		sync();
		const legend = fieldset.querySelector(':scope > legend');
		if (legend) legend.after(range);
		else fieldset.prepend(range);
		return true;
	}

	function element(tag, className, text) {
		const node = document.createElement(tag);
		node.className = className;
		if (text) node.textContent = text;
		return node;
	}

	function group(title, content, open = false) {
		const details = element('details', 'ng-facet-group');
		details.open = open;
		content.before(details);
		details.append(element('summary', '', title), content);
	}

	function amount(value) {
		return persianDigits(value.replace(/\d+/, part => part.replace(/\B(?=(\d{3})+(?!\d))/g, '٬')));
	}

	function heading(panel, form, unit) {
		const head = element('div', 'ng-facet-head');
		head.append(element('h2', '', 'فیلترها'));
		panel.prepend(head);
		// Build removable chips from the applied values, not pending edits or
		// arbitrary URL parameters. The server already supplies the safe reset URL.
		const reset = form.querySelector('.ng-filter-actions a');
		if (!reset) return;
		reset.setAttribute('aria-label', reset.textContent);
		reset.textContent = 'حذف فیلترها';
		head.append(reset);
		const url = new URL(reset.href);
		const applied = [];
		for (const [name, label] of [['min_price', 'از'], ['max_price', 'تا'], ['ng_stock', 'فقط کالاهای موجود']]) {
			const field = form.elements.namedItem(name);
			if (!field?.defaultValue || (name === 'ng_stock' && !field.defaultChecked)) continue;
			url.searchParams.set(name, field.defaultValue);
			applied.push([name, name === 'ng_stock' ? label : `${label} ${amount(field.defaultValue)} ${unit}`]);
		}
		if (!applied.length) return;
		const chips = element('div', 'ng-facet-chips');
		for (const [name, text] of applied) {
			const link = element('a', '', text);
			const destination = new URL(url);
			destination.searchParams.delete(name);
			link.href = destination.href;
			link.setAttribute('aria-label', `حذف فیلتر: ${text}`);
			chips.append(link);
		}
		head.after(chips);
	}

	function init() {
		const panel = document.querySelector('.category-page-row .hide-for-medium #shop-sidebar.sidebar-inner');
		const toolbar = document.querySelector('.ng-catalog-toolbar');
		const fallback = toolbar?.querySelector('details.ng-filters');
		const form = fallback?.querySelector('form.ng-filter-form');
		const access = form?.querySelector('.ng-sidebar-access');
		const trigger = access?.querySelector('a.filter-button[data-open="#shop-sidebar"]');
		const fields = form?.querySelector('.ng-price-filter');
		const legend = fields?.querySelector('legend');
		const labels = fields?.querySelectorAll('label');
		if (!panel || !trigger || !legend || labels.length !== 2 || panel.closest('form')) return;
		const widgets = panel.querySelectorAll(':scope > .widget_price_filter');
		const widget = widgets[0];
		if (widgets.length > 1 || (widget && (!widget.querySelector('.price_slider_amount input[name=min_price]')
			|| !widget.querySelector('.price_slider_amount input[name=max_price]')))) return;

		const unit = fields.dataset.unit || '';
		heading(panel, form, unit);
		const search = panel.querySelector('.widget_product_search input[type=search]');
		if (search) search.placeholder = 'جستجو در محصولات';
		// Standard list widgets only: leave custom titles, dropdowns and
		// plugin-specific block markup to their own controllers.
		for (const list of panel.querySelectorAll('.widget_product_categories > ul.product-categories, .widget_layered_nav > ul.woocommerce-widget-layered-nav-list')) {
			const title = list.parentNode.querySelector('.widget-title');
			if (!title?.textContent.trim() || title.childElementCount) continue;
			title.hidden = true;
			list.parentNode.querySelector('.is-divider')?.remove();
			group(title.textContent.trim(), list, !!list.querySelector('.current-cat, .chosen'));
		}
		for (const [i, label] of labels.entries()) {
			const input = label.querySelector('input');
			label.replaceChildren(i ? 'تا' : 'از', input, element('span', '', unit));
		}
		legend.classList.add('screen-reader-text');
		group('محدوده قیمت', fields, true);
		if (widget) {
			if (ngCatalogRange(form, widget)) {
				for (const [i, slider] of fields.querySelectorAll('input[type=range]').entries()) {
					labels[i].querySelector('input').placeholder = amount(i ? slider.max : slider.min);
				}
			}
			// Retain Woo's DOM and initialization, but don't expose two price forms.
			widget.hidden = true;
			widget.before(form);
		} else {
			panel.append(form);
		}
		panel.classList.add('ng-facet-panel');
		enhancePriceFields(form, fields.querySelectorAll(
			'input[type="text"][name="min_price"], input[type="text"][name="max_price"]'));
		const stock = form.querySelector('.ng-stock-filter input');
		if (stock) stock.setAttribute('role', 'switch');
		trigger.querySelector('strong').textContent = 'فیلترها';
		trigger.classList.add('ng-filter-toggle');
		if (fallback.querySelector('.is-active')) trigger.classList.add('is-active');
		fallback.replaceWith(trigger);
		access.remove();
		toolbar.classList.add('ng-with-panel');
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
	else init();
})();
