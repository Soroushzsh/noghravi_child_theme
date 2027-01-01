"""Offline classic Flatsome shop: one functional panel in both grid and drawer."""
from mobile_feedback import run

price = """
<aside class="widget widget_price_filter"><form>
 <div class="price_slider_amount" data-step="10">
 <input name="min_price" data-min="10000000"><input name="max_price" data-max="25000000">
 </div>
</form></aside>"""

page = """
<script>document.body.classList.add('ng-catalog')</script>
<div class="category-filtering category-filter-row show-for-medium">
 <a class="filter-button uppercase plain" href="#" data-open="#shop-sidebar" aria-controls="shop-sidebar"
    role="button" aria-haspopup="dialog"><i class="icon-equalizer"></i><strong>فیلتر</strong></a>
 <div class="inline-block"><a href="/shop/">رنگ</a></div>
</div>
<main id="main"><div class="row category-page-row" style="padding-block:20px">
 <div class="col large-3 hide-for-medium">
 <div id="shop-sidebar" class="sidebar-inner col-inner">
 <aside class="widget widget_product_search"><form class="searchform" role="search">
 <div class="flex-row relative"><div class="flex-col flex-grow"><input name="s" class="search-field mb-0" type="search"></div>
 <div class="flex-col"><button class="ux-search-submit submit-button secondary button icon mb-0" aria-label="جستجو"><i class="icon-search"></i></button></div>
 </div></form></aside>
 <aside class="widget widget_product_categories"><span class="widget-title shop-sidebar">دسته‌بندی کالاها</span>
 <div class="is-divider small"></div><ul class="product-categories">
 <li class="cat-item"><a href="/rings/">انگشتر</a></li><li class="cat-item"><a href="/gifts/">هدیه</a></li>
 </ul></aside>""" + price + """
 </div></div>
 <div class="col large-9"><div class="ng-catalog-toolbar">
 <details class="ng-filters"><summary class="ng-filter-toggle is-active">فیلتر</summary>
 <form class="ng-filter-form" method="get" action="/shop/">
 <input type="hidden" name="filter_color" value="red">
 <input type="hidden" name="orderby" value="date">
 <fieldset class="ng-price-filter" data-unit="تومان">
 <legend>محدوده قیمت (تومان)</legend>
 <label>از قیمت<input type="text" name="min_price" inputmode="decimal" maxlength="24" dir="ltr" value=""></label>
 <label>تا قیمت<input type="text" name="max_price" inputmode="decimal" maxlength="24" dir="ltr" value="17500000"></label></fieldset>
 <label class="ng-stock-filter"><input type="checkbox" name="ng_stock" value="1" checked> فقط محصولات موجود</label>
 <div class="ng-filter-actions"><button type="submit" class="button primary">نمایش محصولات</button>
 <a href="/shop/?filter_color=red&amp;orderby=date">حذف فیلترهای قیمت و موجودی</a></div>
 </form></details><form class="woocommerce-ordering"><select class="orderby"><option>مرتب‌سازی بر اساس جدیدترین</option></select></form>
 </div></div></div></main>
<script>
const opener=q('.filter-button'), panel=q('#shop-sidebar'), form=q('.ng-filter-form');
let drawerClicks=0;
opener.addEventListener('click',e=>{
 e.preventDefault();drawerClicks++;
 const drawer=document.createElement('div');drawer.className='mfp-content';
 drawer.style.cssText='position:absolute;top:0;right:0;width:300px;background:white;opacity:1;transform:none';
 drawer.append(panel);document.body.append(drawer);
});
</script>"""

checks = """
check(q('.ng-filter-toggle')===opener && !q('details.ng-filters'),'direct native opener');
check(panel.contains(form) && !form.querySelector('form'),'single price and stock form');
check(q('.woocommerce-ordering').action===form.action,'sort resets page');
if(innerWidth<850){
 check(opener.offsetHeight>=44 && q('.inline-block a').offsetWidth,'touch target, unrelated active facet');
 opener.click();await frame();
 check(drawerClicks===1 && form.offsetWidth && panel.closest('.mfp-content'),'drawer uses original panel');
} else check(!opener.offsetWidth && form.offsetWidth,'no redundant desktop toggle');
check(q('.ng-facet-head h2').textContent==='فیلترها','title');
check(q('.ng-facet-head a').search==='?filter_color=red&orderby=date','server reset URL');
const chips=[...panel.querySelectorAll('.ng-facet-chips a')];
check(chips.length===2 && chips[0].textContent.includes('۱۷٬۵۰۰٬۰۰۰'),'localized active values');
check(chips[0].search==='?filter_color=red&orderby=date&ng_stock=1','remove only price');
check(chips[1].search==='?filter_color=red&orderby=date&max_price=17500000','remove only stock');
check(form.elements.max_price.value==='۱۷٬۵۰۰٬۰۰۰' &&
    new FormData(form).get('max_price')==='17500000','grouped applied field, unchanged FormData');
check(!q('.product-categories a').offsetWidth,'categories collapsed');
q('.widget_product_categories summary').click();await frame();
check(q('.product-categories a').offsetHeight>=44 && q('.product-categories a').pathname==='/rings/','category link');
q('.widget_product_categories summary').click();
check(q('.searchform').elements.s && q('.searchform button').offsetWidth>=44,'native search preserved');
check(panel.scrollWidth<=panel.clientWidth+1 && form.scrollWidth<=form.clientWidth+1,'panel fits');
check(document.documentElement.scrollWidth<=innerWidth,'no page overflow');
"""

interaction = """
check(!q('.widget_price_filter').offsetWidth,'no duplicate widget');
const min=form.elements.min_price,max=form.elements.max_price,stock=form.elements.ng_stock;
const low=q('.ng-range input');
check(low.offsetWidth && min.value==='' && min.placeholder==='۱۰٬۰۰۰٬۰۰۰' &&
    !new FormData(form).has('min_price'),'range with unset minimum');
low.focus();low.stepUp();low.dispatchEvent(new Event('input',{bubbles:true}));
check(min.value==='۱۰٬۰۰۰٬۰۱۰' && max.value==='۱۷٬۵۰۰٬۰۰۰' &&
    new FormData(form).get('min_price')==='10000010','slider formats only its own field without changing FormData');
max.focus();
check(document.activeElement===max && max.value==='17500000','applied maximum is editable on focus');
min.focus();
check(document.activeElement===min && min.value==='10000010' && max.value==='۱۷٬۵۰۰٬۰۰۰',
    'slider minimum is editable on focus, maximum regroups on blur');
check(stock.checked && stock.getAttribute('role')==='switch','stock');
stock.click();check(!new FormData(form).has('ng_stock'),'clear stock');
const submit=()=>{
    let allowed=false;
    const intercept=event=>{allowed=!event.defaultPrevented;event.preventDefault();};
    form.addEventListener('submit',intercept);
    form.requestSubmit();
    form.removeEventListener('submit',intercept);
    return allowed;
};
min.value='۱۹٬۰۰۰٬۰۰۰';
q('.ng-filter-form summary').click();
check(!submit() && !max.validity.valid && max.closest('details').open,'show invalid range inside closed section');
min.value='۱۱٬۰۰۰٬۰۰۰';min.dispatchEvent(new Event('input',{bubbles:true}));
check(submit() && new FormData(form).get('min_price')==='11000000' && max.validity.valid,'exact amount');
"""

formatting = """
const min=form.elements.min_price,max=form.elements.max_price;
const type=(field,value)=>{
    field.focus();field.value=value;field.dispatchEvent(new Event('input',{bubbles:true}));
};
check(max.value==='۱۷٬۵۰۰٬۰۰۰٫۰۰۰۰۱۰۰' && max.defaultValue==='17500000.0000100',
    'applied decimal is grouped with full precision');
max.focus();
check(max.value==='17500000.0000100','focus restores every applied decimal digit');
max.blur();
const precise='12345678.1234567890120';
type(min,precise);min.blur();
check(min.value==='۱۲٬۳۴۵٬۶۷۸٫۱۲۳۴۵۶۷۸۹۰۱۲۰' && min.value.length===min.maxLength &&
    new FormData(form).get('min_price')===precise,'format a precise price at the length limit');
min.focus();
check(min.value===precise,'focus preserves exact manual precision');
min.blur();
let submitted;
form.addEventListener('submit',event=>{
    if(!event.defaultPrevented) submitted=new FormData(form);
    event.preventDefault();
},{once:true});
form.requestSubmit();
check(submitted?.get('min_price')===precise && submitted.get('max_price')==='17500000.0000100',
    'native submit normalizes both grouped prices without rounding');
const wide='12345678.123456789012000';
type(min,wide);min.blur();
check(min.value===wide && min.maxLength===24,
    'keep a price editable if grouping would exceed maxlength');
type(min,'.123400');min.blur();
check(min.value==='٫۱۲۳۴۰۰' && new FormData(form).get('min_price')==='.123400','do not group a leading decimal');
type(min,'۱۲٬۳۴۵۶');min.blur();
check(min.value==='۱۲٬۳۴۵۶' && new FormData(form).get('min_price')==='۱۲٬۳۴۵۶','leave invalid manual grouping alone');
type(min,'');min.blur();
check(min.value==='' && !new FormData(form).has('min_price'),'a cleared price remains blank and omitted');
check(q('.ng-facet-chips a').search==='?filter_color=red&orderby=date&ng_stock=1' &&
    q('.ng-facet-chips a').textContent.includes('۱۷٬۵۰۰٬۰۰۰.۰۰۰۰۱۰۰'),'editing never rewrites preset chips');
"""

search_while_loading = """
if(innerWidth<850){opener.click();await frame();}
const submit=q('.widget_product_search button'), search=submit.form;
const target=()=>{
    const r=submit.getBoundingClientRect();
    return document.elementFromPoint(r.x+r.width/2,r.y+r.height/2);
};
const ordinary=document.createElement('button');
ordinary.className='button loading';
document.body.append(ordinary);
check(getComputedStyle(ordinary).pointerEvents==='none','parent loading behavior still present');
let submitted=0;
search.addEventListener('submit',e=>{e.preventDefault();submitted++;});
search.elements.s.value='دستبند';
const icon=submit.querySelector('i'), before=submit.getBoundingClientRect();
if(innerWidth>=850)submit.type='submit';
submit.classList.add('loading');
await frame();
const after=submit.getBoundingClientRect(), spinner=getComputedStyle(submit,'::after');
check(before.width===after.width && before.height===after.height,'stable loading button');
check(getComputedStyle(icon).opacity==='0' && spinner.content!=='none' &&
    spinner.borderLeftColor===spinner.borderBottomColor && spinner.borderLeftColor!==spinner.borderTopColor &&
    spinner.borderTopColor===spinner.borderRightColor,'native half-ring replaces icon while loading');
check(submit.contains(target()),'pending suggestions do not swallow submit click');
target().click();
check(submitted===1 && search.elements.s.value==='دستبند','one native search submission');
for (const [el,attr] of [[submit,'disabled'],[submit,'aria-disabled'],[submit,'aria-busy'],[search,'aria-busy']]){
    el.setAttribute(attr,'true');
    check(!submit.contains(target()),'honor '+attr);
    el.removeAttribute(attr);
}
search.classList.add('processing');
check(!submit.contains(target()),'busy form remains locked');
search.classList.remove('processing');
submit.classList.remove('loading');
check(submit.contains(target()) && submitted===1 && getComputedStyle(icon).opacity==='1','ordinary button restored');
"""

if __name__ == '__main__':
    for width in (320, 390, 849, 850, 1440):
        run(page, search_while_loading, width, filters=True)
    for width in (320, 390, 480, 768, 849, 850, 1024, 1440):
        run(page, checks + interaction, width, filters=True)
    run(page.replace(price, ''), checks + """
        check(!q('.ng-range') && form.elements.max_price.offsetWidth,'manual prices without bound metadata');
        """, 390, filters=True)
    run(page.replace('data-step="10"', 'data-step="0.01"'), checks + """
        check(!q('.ng-range') && form.elements.max_price.offsetWidth,'no rounded slider for fractional metadata');
        """, 850, filters=True)
    run(page.replace('value="17500000"', 'value="17500000.0000100"'), formatting, 850, filters=True)
    inactive = page.replace('value="17500000"', 'value=""').replace(' is-active', '')
    inactive = inactive.replace('<a href="/shop/?filter_color=red&amp;orderby=date">حذف فیلترهای قیمت و موجودی</a>', '')
    inactive = inactive.replace('<label class="ng-stock-filter"><input type="checkbox" name="ng_stock" value="1" checked> فقط محصولات موجود</label>', '')
    run(inactive, """
        check(!q('.ng-facet-chips') && !q('.ng-facet-head a') && !q('.ng-stock-filter'),'no invented filters');
        check([...new FormData(form).keys()].join(',')==='filter_color,orderby','untouched price not sent');
        check(q('.ng-range input').offsetWidth && q('.ng-filter-actions button').offsetWidth,'usable without companion');
        """, 1024, filters=True)
    run(page.replace('class="cat-item"', 'class="cat-item current-cat"', 1), """
        check(q('.current-cat').closest('details').open && q('.current-cat a').offsetWidth,'current category exposed');
        """, 1440, filters=True)
    attribute = """<aside class="widget widget_layered_nav"><span class="widget-title">رنگ</span>
        <ul class="woocommerce-widget-layered-nav-list"><li class="chosen"><a href="/shop/">قرمز</a></li></ul></aside>"""
    run(page.replace(price, attribute + price), """
        check(q('.chosen').closest('details').open && q('.chosen a').pathname==='/shop/','active attribute retained');
        """, 1440, filters=True)
