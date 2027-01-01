"""Loopback smoke tests for the catalog sidebar price-range enhancement."""
from mobile_feedback import assets, run


# Expose the private helper only inside this loopback fixture.
script = (assets / "filters.js").read_text(encoding="utf-8").replace(
    "function ngCatalogRange(", "window.ngCatalogRange = ngCatalogRange; function ngCatalogRange(", 1)
body = """
<form class="ng-filter-form" action="/shop/">
 <fieldset class="ng-price-filter">
  <legend>محدوده قیمت (تومان)</legend>
  <label>از قیمت<input type="text" name="min_price" inputmode="decimal" value=""></label>
  <label>تا قیمت<input type="text" name="max_price" inputmode="decimal" value=""></label>
 </fieldset>
 <button type="submit">نمایش محصولات</button>
</form>
<aside class="widget_price_filter">
 <div class="price_slider_amount" data-step="10">
  <input type="hidden" name="min_price" data-min="10000000" value="11000000">
  <input type="hidden" name="max_price" data-max="25000000" value="24000000">
 </div>
</aside>
<script>""" + script + """</script>
"""

setup = """
const form = q('.ng-filter-form');
const widget = q('.widget_price_filter');
const min = form.elements.namedItem('min_price');
const max = form.elements.namedItem('max_price');
"""

checks = setup + """
let submits = 0;
form.addEventListener('submit', e => { e.preventDefault(); submits++; });
check(ngCatalogRange(form, widget) === true, 'mounted from native widget metadata');
check(ngCatalogRange(form, widget) === true && form.querySelectorAll('.ng-range').length === 1,
    'repeat call does not duplicate sliders');
const range = form.querySelector('.ng-range');
const [low, high] = range.querySelectorAll('input[type=range]');
check(range.parentElement.matches('fieldset.ng-price-filter') && range.nextElementSibling.contains(min),
    'sliders are before the price fields inside the fieldset');
check(getComputedStyle(range).direction === 'ltr' && range.dir === 'ltr', 'ascending direction in RTL');
check(low.value === '10000000' && high.value === '25000000' && low.step === '10' && high.step === '10',
    'uses bounds and step, not widget current values');
check(!min.value && !max.value, 'text fields stay blank on mount');
check(range.style.getPropertyValue('--low') === '0%' && range.style.getPropertyValue('--high') === '100%',
    'initial CSS positions');
check(low.getAttribute('aria-label') === 'کمترین قیمت' && high.getAttribute('aria-label') === 'بیشترین قیمت'
    && low.getAttribute('aria-valuetext') === '۱۰٬۰۰۰٬۰۰۰', 'Persian accessible names and value');
low.focus();
check(document.activeElement === low, 'lower slider focusable');
high.focus();
check(document.activeElement === high, 'upper slider focusable');

const input = el => el.dispatchEvent(new Event('input', {bubbles: true}));
const set = (el, value) => { el.value = value; input(el); };
// Exercise the shared range input path; this harness cannot send trusted key or touch events.
low.stepUp();
input(low);
check(min.value === '۱۰٬۰۰۰٬۰۱۰' && !max.value, 'range input writes only its own bound');
check([...new FormData(form).keys()].join(',') === 'min_price,max_price', 'no extra named controls');
check(!low.hasAttribute('name') && !high.hasAttribute('name'), 'unnamed range inputs');

set(min, '۱۷٬۵۰۰٬۰۰۰٫۰۰۰۰۰۰۰۰۰۰۱');
check(min.value === '۱۷٬۵۰۰٬۰۰۰٫۰۰۰۰۰۰۰۰۰۰۱' && low.value === '17500000'
    && range.style.getPropertyValue('--low') === '50%', 'grouped manual minimum projects without mutation');
set(high, '16000000');
check(max.value === '۱۷٬۵۰۰٬۰۱۰' && min.value === '۱۷٬۵۰۰٬۰۰۰٫۰۰۰۰۰۰۰۰۰۰۱',
    'upper slider respects tiny fractional part without rounding manual text');
check(high.getAttribute('aria-valuetext') === '۱۷٬۵۰۰٬۰۱۰', 'accessible value updates');

set(max, '۱۸٬۰۰۰٬۰۰۹٫۹');
set(low, '19000000');
check(min.value === '۱۸٬۰۰۰٬۰۰۰' && max.value === '۱۸٬۰۰۰٬۰۰۹٫۹' && high.value === '18000010',
    'lower slider cannot cross precise manual maximum');
set(min, '');
check(!min.value && low.value === '10000000', 'cleared manual minimum remains unset');
set(max, '۹۹۹۹۹۹۹۹٫۱');
check(max.value === '۹۹۹۹۹۹۹۹٫۱' && high.value === '25000000', 'only the visual endpoint is clamped');
set(max, 'نامعتبر');
check(max.value === 'نامعتبر', 'invalid text is left to existing validation');
check(!submits, 'no auto-submit');
"""

fallback = setup + """
min.value = '۱۷٬۵۰۰٬۰۰۰٫۱۲';
check(ngCatalogRange(form, widget) === false && !form.querySelector('.ng-range'), 'manual-only fallback');
check(min.value === '۱۷٬۵۰۰٬۰۰۰٫۱۲' && max.value === '' && !min.disabled && !max.disabled,
    'fallback preserves editable text');
"""

if __name__ == "__main__":
    run(body, checks, 390)
    run(body.replace('<aside class=', '<aside hidden class='), checks, 390)
    run(body.replace('data-min="10000000"', 'data-min="0"').replace(
        'name="max_price" inputmode="decimal" value=""',
        'name="max_price" inputmode="decimal" value="١٬٢٣٤٫٥٦"'), setup + """
check(ngCatalogRange(form, widget) === true, 'zero is valid widget metadata');
const [low, high] = form.querySelectorAll('.ng-range input');
check(low.value === '0' && high.value === '1240', 'prefilled Arabic-Indic amount projects on mount');
check(!min.value && max.value === '١٬٢٣٤٫٥٦', 'mount preserves original prefilled text');
""", 390)
    for before, after in (
        ('class="widget_price_filter"', 'class="unknown-widget"'),
        ('data-step="10"', ''),
        ('data-step="10"', 'data-step="0"'),
        ('data-step="10"', 'data-step="0.5"'),
        ('data-min="10000000"', 'data-min="10000000.1"'),
        ('data-max="25000000"', 'data-max="unknown"'),
        ('data-max="25000000"', 'data-max="9007199254740993"'),
        ('data-max="25000000"', 'data-max="10000000"'),
        ('data-max="25000000"', 'data-max="25000001"'),
    ):
        run(body.replace(before, after), fallback, 390)
