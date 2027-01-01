"""Isolated classic checkout DOM regression; no WooCommerce runtime or provider calls."""
from mobile_feedback import assets, run


STALE = "لطفا ابتدا استان خود را انتخاب نمایید"
SCRIPT = "<script>" + (assets / "checkout.js").read_text(encoding="utf-8") + "</script>"


def address(prefix, iran=False, province=False):
    def field(key, control):
        name = prefix + "_" + key
        return f'<p id="{name}_field">{control.format(name=name)}</p>'

    country = field("country", '<select id="{name}" name="{name}">'
                    f'<option value="IR" {"selected" if iran else ""}>ایران</option>'
                    f'<option value="DE" {"" if iran else "selected"}>آلمان</option></select>')
    state = field("state", '<select id="{name}" name="{name}" required>'
                  '<option value="">استان</option>'
                  f'<option value="THR" {"selected" if province else ""}>تهران</option></select>')
    city = field("city", '<select id="{name}" name="{name}" required>'
                 f'<option value="">{STALE}</option>'
                 '<option value="tehran" selected>تهران</option></select>')
    district = field("district", '<input id="{name}" name="{name}" value="D1">')
    address_line = field("address_1", '<input id="{name}" name="{name}" value="Example">')
    postcode = field("postcode", '<input id="{name}" name="{name}" value="12345">')
    locality = district + city if prefix == "billing" else city + district
    return f'<div id="{prefix}">{country}{locality}{address_line}{state}{postcode}</div>'


FORM = '<form class="checkout">' + address("billing", True, True) + address("shipping") + '</form>'
BASELINE = """
<script>
    const before = Object.fromEntries(new FormData(q('form')));
    const cityBefore = q('#billing_city');
    const stateBefore = q('#billing_state');
    let changes = 0;
    q('form').addEventListener('change', () => changes++);
</script>
"""
CHECKS = """
const stale = 'لطفا ابتدا استان خود را انتخاب نمایید';
const ready = 'شهر را انتخاب کنید';
const option = side => q('#' + side + '_city').options[0];
const order = side => [...q('#' + side).children].map(row =>
    row.id.slice(side.length + 1, -'_field'.length)).join(' ');
const change = (selector, value) => {
    const field = q(selector);
    field.value = value;
    field.dispatchEvent(new Event('change', { bubbles: true }));
};
const billingOriginal = 'country district city address_1 state postcode';
const shippingOriginal = 'country city district address_1 state postcode';
const billingEnhanced = 'country state district city address_1 postcode';
const shippingEnhanced = 'country state city district address_1 postcode';
check(order('billing') === billingEnhanced, 'province before billing district and city');
check(order('shipping') === shippingOriginal && option('shipping').textContent === stale,
    'initial non-IR shipping untouched');
check(option('billing').textContent === ready && option('billing').value === '',
    'initial ready prompt and unchanged option value');
const after = Object.fromEntries(new FormData(q('form')));
check(Object.keys(before).length === Object.keys(after).length &&
    Object.entries(before).every(([key, value]) => after[key] === value),
    'all field keys and values preserved');
check(changes === 0 && q('#billing_city') === cityBefore && q('#billing_state') === stateBefore &&
    cityBefore.required && stateBefore.required, 'no synthetic changes or control recreation');

cityBefore.innerHTML = `<option value="">${stale}</option><option value="rey">ری</option>`;
await frame();
check(option('billing').textContent === ready && cityBefore.value === '' && changes === 0,
    'eventless options refresh without choosing a city');
cityBefore.innerHTML = `<option value="">${stale}</option>
    <option value="" disabled>در حال بارگیری</option>
    <optgroup label="ناموجود" disabled><option value="rey">ری</option></optgroup>`;
await frame();
check(option('billing').textContent === stale, 'no translation without a usable city');
cityBefore.innerHTML = `<option value="">${stale}</option><option value="rey">ری</option>`;
await frame();
change('#billing_state', '');
await frame();
check(option('billing').textContent === stale && order('billing') === billingEnhanced,
    'resetting province restores prompt, not order');
change('#billing_state', 'THR');
await frame();
check(option('billing').textContent === ready, 'selecting province restores ready prompt');

change('#shipping_country', 'IR');
await frame();
check(order('shipping') === shippingEnhanced && option('shipping').textContent === stale,
    'IR shipping orders independently with no province selected');
change('#shipping_state', 'THR');
await frame();
check(option('shipping').textContent === ready, 'shipping uses its own province');

change('#billing_country', 'DE');
await frame();
check(order('billing') === billingOriginal && option('billing').textContent === stale &&
    order('shipping') === shippingEnhanced && option('shipping').textContent === ready,
    'country switch restores billing only');
option('billing').textContent = 'راهنمای سفارشی';
change('#billing_country', 'IR');
await frame();
check(order('billing') === billingEnhanced && option('billing').textContent === 'راهنمای سفارشی',
    'custom city prompt not overwritten');
option('billing').firstChild.data = stale;
await frame();
check(option('billing').textContent === ready, 'provider text refresh picked up');
option('billing').textContent = 'راهنمای جدید';
change('#billing_country', 'DE');
change('#shipping_country', 'DE');
await frame();
check(order('billing') === billingOriginal && option('billing').textContent === 'راهنمای جدید' &&
    order('shipping') === shippingOriginal && option('shipping').textContent === stale,
    'restoration preserves newer provider text and original field order');
check(changes === 8 && q('#shipping_district').value === 'D1', 'only supplied changes, district intact');
"""

ENHANCED = f"""
<script>
    const placeholderMarkup = `<span class="select2-selection__clear" aria-hidden="true">×</span>
        <span class="select2-selection__placeholder"><em>لطفا ابتدا </em><strong>استان خود را انتخاب نمایید</strong></span>`;
    for (const side of ['billing', 'shipping']) {{
        const city = q('#' + side + '_city');
        city.selectedIndex = 0;
        city.insertAdjacentHTML('afterend', `<span class="select2-container">
            <span id="select2-${{city.id}}-container" class="select2-selection__rendered"
                title="{STALE}">${{placeholderMarkup}}</span></span>`);
    }}
    const originalMarkup = q('#select2-billing_city-container em');
    const originalClear = q('#select2-billing_city-container .select2-selection__clear');
</script>
"""
ENHANCED_CHECKS = """
const stale = 'لطفا ابتدا استان خود را انتخاب نمایید';
const ready = 'شهر را انتخاب کنید';
const rendered = q('#select2-billing_city-container');
const placeholder = () => rendered.querySelector('.select2-selection__placeholder');
const visibleLabel = () => (placeholder() || rendered).textContent.trim();
const setField = (selector, value) => {
    const field = q(selector);
    field.value = value;
    field.dispatchEvent(new Event('change', { bubbles: true }));
};

check(visibleLabel() === ready && placeholder().getClientRects().length > 0 &&
    getComputedStyle(placeholder()).visibility === 'visible', 'visible enhanced prompt on load');
check(rendered.title === stale && rendered.querySelector('em') === originalMarkup &&
    rendered.querySelector('.select2-selection__clear') === originalClear,
    'enhanced title, nested markup and clear control preserved');
check(q('#select2-shipping_city-container .select2-selection__placeholder').textContent === stale,
    'enhanced non-IR shipping untouched');

// SelectWoo can render the cached old string again even after the option has been fixed.
rendered.innerHTML = placeholderMarkup;
const refreshedMarkup = rendered.querySelector('em');
await frame();
check(visibleLabel() === ready && rendered.querySelector('em') === refreshedMarkup,
    'refreshed visible placeholder is corrected without replacing its markup');
cityBefore.innerHTML = `<option value="">${stale}</option><option value="rey">${stale}</option>`;
rendered.innerHTML = `<span class="select2-selection__clear">×</span>${stale}`;
await frame();
check(rendered.textContent === '×' + ready && cityBefore.options[0].textContent === ready &&
    cityBefore.value === '' && changes === 0, 'eventless option refresh and plain rendered prompt');

setField('#billing_city', 'rey');
await frame();
check(rendered.textContent === '×' + stale && cityBefore.value === 'rey' &&
    cityBefore.options[1].textContent === stale, 'restore owned render on real city selection');
rendered.innerHTML = `<strong>${stale}</strong>`;
await frame();
check(visibleLabel() === stale && rendered.firstElementChild.tagName === 'STRONG',
    'never rewrite the label of a selected real city');

rendered.innerHTML = placeholderMarkup;
setField('#billing_city', '');
await frame();
check(visibleLabel() === ready, 'city cleared back to visible prompt');
setField('#billing_state', '');
await frame();
check(visibleLabel() === stale && rendered.title === stale, 'visible prompt restored on province reset');
setField('#billing_state', 'THR');
await frame();
check(visibleLabel() === ready, 'visible prompt corrected after province selection');
setField('#billing_country', 'DE');
await frame();
check(visibleLabel() === stale && rendered.title === stale &&
    rendered.querySelector('strong').textContent === 'استان خود را انتخاب نمایید',
    'country switch restores original nested label and leaves title intact');
setField('#billing_country', 'IR');
await frame();
placeholder().querySelector('em').firstChild.data = 'راهنمای سفارشی';
await frame();
check(visibleLabel() === 'راهنمای سفارشی' && changes === 6,
    'new provider text preserved and no synthetic changes');
"""


if __name__ == "__main__":
    run(FORM + BASELINE + SCRIPT, CHECKS)
    run(FORM + ENHANCED + BASELINE + SCRIPT, ENHANCED_CHECKS)
    untouched = f"""
    check(q('#billing_city').options[0].textContent === '{STALE}' &&
        q('#billing_city_field').nextElementSibling === q('#billing_address_1_field'),
        'outside Persian classic checkout untouched');
    """
    run(FORM.replace('class="checkout"', 'class="other"') + SCRIPT, untouched)
    run("<script>document.documentElement.lang = 'en-US';</script>" + FORM + SCRIPT, untouched)
    run('<form class="checkout"><input name="unrelated" value="keep"></form>' + SCRIPT,
        "check(q('form').elements.namedItem('unrelated').value === 'keep', 'absent address fields');")
    notices = """
    <script>
        const listeners = {};
        window.jQuery = target => ({on: (name, ...args) => {
            if (target === document.body) listeners[name.split('.')[0]] = args.at(-1);
        }});
    </script>
    <form class="checkout">
        <div class="woocommerce-NoticeGroup-checkout"></div>
        <input id="billing_email" type="email" name="billing_email">
        <button type="button" id="place_order">ثبت سفارش</button>
    </form>"""
    run(notices + SCRIPT, """
        const button = q('#place_order'), group = q('.woocommerce-NoticeGroup-checkout');
        button.focus(); listeners.checkout_error();
        check(document.activeElement === button, 'leave missing notices alone');
        group.innerHTML = '<ul role="alert" class="woocommerce-error"><li>نشانی را بررسی کنید</li></ul>';
        listeners.checkout_error();
        check(document.activeElement === group.firstChild && group.firstChild.tabIndex === -1 &&
            group.firstChild.getAttribute('role') === 'alert', 'keyboard reaches native Woo errors');
        q('#billing_email').focus();
        listeners.checkout_error();
        check(document.activeElement === q('#billing_email'), 'do not steal provider or field focus');
        group.innerHTML = '<ul class="woocommerce-error" tabindex="0"><li>خطا</li></ul>';
        button.focus(); listeners.checkout_error();
        check(document.activeElement === group.firstChild && group.firstChild.tabIndex === 0,
            'repeated errors use updated summary and retain provider tabindex');
    """)
