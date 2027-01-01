(() => {
    'use strict';

    const stale = 'لطفا ابتدا استان خود را انتخاب نمایید';
    const chooseCity = 'شهر را انتخاب کنید';

    function renderedLabel(city, row) {
        const rendered = row.querySelector('#select2-' + city.id + '-container.select2-selection__rendered') ||
            (city.nextElementSibling?.matches('.select2-container') &&
                city.nextElementSibling.querySelector('.select2-selection__rendered'));
        return rendered && (rendered.querySelector('.select2-selection__placeholder') || rendered);
    }

    function textNodes(label) {
        // Change text nodes only: keep the widget's markup, clear button and title.
        const walker = document.createTreeWalker(label, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) {
            const node = walker.currentNode;
            if (!node.parentElement.closest('.select2-selection__clear')) nodes.push(node);
        }
        return nodes;
    }

    const textOf = nodes => nodes.map(node => node.data).join('').trim();

    function address(form, prefix) {
        const find = suffix => form.querySelector('#' + prefix + '_' + suffix);
        let position;
        let prompt;
        let renderedEdit;

        function restoreOrder() {
            if (!position) return;
            const { row, marker } = position;
            if (marker.parentNode && row.parentNode === marker.parentNode) {
                marker.parentNode.insertBefore(row, marker);
            }
            marker.remove();
            position = null;
        }

        return () => {
            const state = find('state');
            const city = find('city');
            const stateRow = find('state_field');
            const cityRow = find('city_field');
            const districtRow = find('district_field');
            const active = find('country')?.value === 'IR' &&
                state?.tagName === 'SELECT' && city?.tagName === 'SELECT' &&
                stateRow?.contains(state) && cityRow?.contains(city);
            const siblings = active && stateRow.parentNode === cityRow.parentNode;

            if (position && (!siblings || position.row !== stateRow ||
                position.marker.parentNode !== stateRow.parentNode)) {
                restoreOrder();
            }
            if (siblings) {
                const first = districtRow?.parentNode === cityRow.parentNode &&
                    (cityRow.compareDocumentPosition(districtRow) & Node.DOCUMENT_POSITION_PRECEDING)
                    ? districtRow : cityRow;
                if (stateRow.compareDocumentPosition(first) & Node.DOCUMENT_POSITION_PRECEDING) {
                    if (!position) {
                        // Remember the exact slot without moving or cloning any other field.
                        const marker = document.createComment('ng-province-position');
                        stateRow.before(marker);
                        position = { row: stateRow, marker };
                    }
                    first.before(stateRow);
                }
            }

            const firstOption = active && state.value && Array.from(city.options).some(
                (option, index) => index > 0 && option.value !== '' && !option.matches(':disabled')
            ) ? city.options[0] : null;
            // An explicit value lets us update the text without changing the submitted value.
            const candidate = firstOption?.hasAttribute('value') && !firstOption.hasAttribute('label')
                ? firstOption : null;
            if (prompt && (prompt.option !== candidate || prompt.option.textContent !== chooseCity)) {
                if (prompt.option.textContent === chooseCity && prompt.option.hasAttribute('value')) {
                    prompt.option.textContent = prompt.text;
                }
                prompt = null;
            }
            if (candidate?.textContent.trim() === stale) {
                prompt = { option: candidate, text: candidate.textContent };
                candidate.textContent = chooseCity;
            }

            const label = prompt && city.selectedOptions[0] === prompt.option
                ? renderedLabel(city, cityRow) : null;
            if (renderedEdit) {
                const previousNodes = textNodes(renderedEdit.label);
                const owned = textOf(previousNodes) === chooseCity && renderedEdit.edits.every(
                    ({ node, text }) => previousNodes.includes(node) && node.data === text
                );
                if (owned && label === renderedEdit.label) return;
                if (owned) {
                    for (const { node, original } of renderedEdit.edits) node.data = original;
                }
                renderedEdit = null;
            }
            if (!label) return;
            const nodes = textNodes(label);
            if (textOf(nodes) !== stale) return;

            const edits = [];
            for (const node of nodes) {
                if (!node.data.trim()) continue;
                const text = edits.length ? '' : chooseCity;
                edits.push({ node, original: node.data, text });
                node.data = text;
            }
            renderedEdit = { label, edits };
        };
    }

    function init() {
        if (!/^fa(?:-|$)/i.test(document.documentElement.lang)) return;
        const form = document.querySelector('form.checkout');
        if (!form) return;
        const billing = address(form, 'billing');
        const shipping = address(form, 'shipping');
        const refresh = () => { billing(); shipping(); };
        let pending = false;
        const schedule = () => {
            if (pending) return;
            pending = true;
            queueMicrotask(() => {
                pending = false;
                refresh();
            });
        };

        const fields = '#billing_country, #billing_state, #billing_city, #shipping_country, #shipping_state, #shipping_city';
        if (window.jQuery) {
            // WooCommerce and shipping plugins can also trigger jQuery-only changes.
            window.jQuery(form).on('change', fields, schedule);
            // Classic Woo scrolls to the refreshed notices. Keep keyboard users
            // at the same summary without competing with its scroll or a gateway.
            window.jQuery(document.body).on('checkout_error.ngCheckout', () => {
                const summary = form.querySelector('.woocommerce-NoticeGroup-checkout .woocommerce-error');
                const active = document.activeElement;
                if (!summary?.getClientRects().length || (active !== document.body &&
                    !active?.matches('#place_order, [name="woocommerce_checkout_place_order"]'))) return;
                if (!summary.hasAttribute('tabindex')) summary.tabIndex = -1;
                summary.focus({ preventScroll: true });
            });
        } else {
            form.addEventListener('change', event => {
                if (event.target.matches(fields)) schedule();
            });
        }
        refresh();
        // Option lists and field nodes may be replaced without a native change event.
        new MutationObserver(schedule).observe(form, {
            subtree: true, childList: true, characterData: true, attributes: true,
            attributeFilter: ['value', 'selected', 'disabled', 'label']
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
