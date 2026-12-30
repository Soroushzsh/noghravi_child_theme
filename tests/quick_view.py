"""Loopback Quick View checks. No WordPress runtime or real cart submissions."""
import base64
import json
import re
from zipfile import ZipFile
from mobile_feedback import root, run, parent

with ZipFile(parent) as z:
    icons = base64.b64encode(z.read('flatsome/assets/css/icons/fl-icons.woff2')).decode()
    setup = z.read('flatsome/inc/functions/function-setup.php').decode()
    close = re.search(r"flatsome_lightbox_close_button', '(<button.+?</button>)'", setup)[1].replace('%title%', 'بستن')

base = f"""<style>
@font-face{{font-family:fl-icons;src:url(data:font/woff2;base64,{icons})}}
html{{scrollbar-width:none}}:root{{--fs-color-primary:#446084;--fs-color-secondary:#d26e4b}}
</style><script>document.body.classList.add('ng-catalog','woocommerce','archive')</script>"""


def image(number=7, photo=False):
    if photo:
        with ZipFile(root.parent / 'staging-only/noghravi-staging-content.zip') as archive:
            return 'data:image/webp;base64,' + base64.b64encode(archive.read(f'media/ng-test-{number:02d}.webp')).decode()
    return 'data:image/svg+xml;base64,' + base64.b64encode(
        b'<svg xmlns="http://www.w3.org/2000/svg" width="480" height="510"/>').decode()


def price(value='11,000,000'):
    return f"""<span class="woocommerce-Price-amount amount"><bdi>{value}&nbsp;<span class="woocommerce-Price-currencySymbol">تومان</span></bdi></span>"""


def listing(photo=False, long=False):
    links = ['<a href="?paged=1" class="prev page-number" aria-label="قبلی"><i class="icon-angle-left"></i></a>']
    for i in ([1, 2, 3, 4, 5, 0, 98, 99, 100] if long else [1, 2, 3, 4]):
        if i == 2:
            links.append('<span aria-current="page" class="page-number current">2</span>')
        elif not i:
            links.append('<span class="page-number dots">…</span>')
        else:
            links.append(f'<a href="?paged={i}&amp;orderby=date" class="page-number">{i}</a>')
    links.append('<a href="?paged=3" class="next page-number" aria-label="بعدی"><i class="icon-angle-right"></i></a>')
    html = base + f"""<main id="main" class="shop-container" style="padding:18px 0">
    <div style="width:min(270px,90%);margin:auto" class="product-small has-hover">
    <div class="product-small box"><div class="box-image">
    <div><a href="/product/"><img style="aspect-ratio:1;object-fit:cover" src="{image(photo=photo)}"></a></div>
    <div class="image-tools grid-tools text-center hide-for-small bottom hover-slide-in show-on-hover">
    <a class="quick-view quick-view-added" href="#quick-view" data-prod="7" role="button" aria-expanded="false" aria-haspopup="dialog">مشاهده</a>
    </div></div><div class="box-text"><div class="product-title"><a>انگشتر نقره نگین</a></div>
    <span class="price">{price()}</span></div></div></div>
    <div class="container" style="margin-top:20px"><nav class="woocommerce-pagination">
    <ul class="page-numbers nav-pagination links text-center">"""
    return html + ''.join('<li>' + a + '</li>' for a in links) + '</ul></nav></div></main>'


listing_checks = """
const wine='rgb(128, 38, 64)',current=q('.page-number.current');
check(current.getAttribute('aria-current')==='page' && getComputedStyle(current).backgroundColor===wine,'active page');
check(getComputedStyle(current).color==='rgb(255, 255, 255)','active text');
const links=[...document.querySelectorAll('a.page-number')];
for(const a of links) {
    const r=a.getBoundingClientRect();
    check(r.width>=44 && r.height>=44 && r.left>=0 && r.right<=innerWidth,'link fit '+a.textContent);
    if(a.textContent.trim()) check(getComputedStyle(a).fontFeatureSettings.includes('ss01'),'Persian numerals');
}
check(links[0].getBoundingClientRect().x>links[1].getBoundingClientRect().x,'RTL direction');
check(links[1].getAttribute('href')==='?paged=1&orderby=date','sort query changed');
check(document.fonts.check('16px fl-icons'),'arrow font');
const button=q('.quick-view');
if(innerWidth>549){
    button.focus();await new Promise(r=>setTimeout(r,600));
    const r=rect('.quick-view'),img=rect('.box-image');
    check(r.height>=44 && r.width>=80 && r.left>img.left && r.right<img.right && r.bottom<img.bottom,'inset quick view');
    check(q('.box-image').scrollTop===0,'keyboard focus shifted image');
    check(getComputedStyle(button).backgroundColor===wine && parseFloat(getComputedStyle(button).borderRadius)>=10,'button style');
    check(button.dataset.prod==='7' && button.getAttribute('aria-haspopup')==='dialog','product hook');
} else check(!button.offsetWidth,'native mobile visibility');
"""


def popup(photo=False, inside=False, variable=True):
    options = """<table class="variations"><tbody><tr><th class="label"><label for="size">سایز</label></th>
        <td class="value"><select id="size" name="attribute_size"><option>یک گزینه را انتخاب کنید</option>
        <option value="54">۵۴</option></select></td></tr></tbody></table>""" if variable else ''
    return base + f"""<div class="mfp-bg mfp-ready"></div>
    <div class="mfp-wrap mfp-ready {'mfp-close-btn-in' if inside else ''}" tabindex="-1" style="overflow:auto">
    <div class="mfp-container mfp-inline-holder mfp-s-ready"><div class="mfp-content">
    <div class="product-lightbox lightbox-content"><div class="product-quick-view-container">
    <div class="product row row-collapse mb-0"><div class="product-gallery large-6 col">
    <div class="slider slider-show-nav product-gallery-slider main-images mb-0">
    <div class="slide first"><img src="{image(photo=photo)}"></div></div></div>
    <div class="product-info summary large-6 col entry-summary" style="font-size:90%">
    <div class="product-lightbox-inner" style="padding:30px"><a class="plain" href="/product/"><h1>انگشتر نقره نگین</h1></a>
    <div class="is-divider small"></div><p class="price">{price()}</p>
    <div class="woocommerce-product-details__short-description"><p>محصول و قیمت آزمایشی؛ قابل فروش نیست.</p></div>
    <form class="cart {'variations_form' if variable else ''}" method="post" action="">{options}
    {'<div class="woocommerce-variation-add-to-cart variations_button">' if variable else ''}
    <div class="quantity buttons_added"><input type="button" class="minus button" value="−"><input type="number" class="qty" name="quantity" value="1" min="1" max="4"><input type="button" class="plus button" value="+"></div>
    <button type="submit" name="add-to-cart" value="7" class="single_add_to_cart_button button alt">افزودن به سبد خرید</button>{'</div>' if variable else ''}
    </form><div class="product_meta"><span class="posted_in">دسته: <a>انگشتر نقره</a></span></div>
    </div></div></div></div>{close if inside else ''}</div>
    </div></div>{'' if inside else close}</div>"""


popup_checks = """
const panel=rect('.product-lightbox'),photo=rect('.product-gallery img'),summary=rect('.product-info'),close=rect('.mfp-close');
const button=q('.single_add_to_cart_button'),cta=button.getBoundingClientRect();
check(panel.left>=0 && panel.right<=innerWidth && panel.top>=0 && panel.width<=940,'panel width');
check(parseFloat(getComputedStyle(q('.product-lightbox')).borderRadius)>=16,'round panel');
check(photo.width>100 && photo.height>100 && photo.top>=panel.top && photo.bottom<=panel.bottom,'gallery missing');
check(innerWidth>=850?photo.left>=summary.right-1:summary.top>=photo.bottom-1,'gallery alignment');
check(close.width>=44 && close.height>=44 && close.left>=0 && close.top>=0 && close.bottom<=innerHeight,'close control');
check(getComputedStyle(q('.mfp-close')).mixBlendMode==='normal','close contrast');
check(cta.left>=panel.left && cta.right<=panel.right && cta.height>=44,'cart action');
check(getComputedStyle(button).backgroundColor==='rgb(128, 38, 64)' && parseFloat(getComputedStyle(button).borderRadius)>=10,'cart style');
check(q('.qty').value==='1' && q('.qty').max==='4' && q('.plain').pathname==='/product/','form or link');
check(q('.amount').textContent.startsWith('11٬000٬000'),'grouped price');
check(q('.mfp-wrap').scrollWidth<=q('.mfp-wrap').clientWidth+1,'modal overflow');
if(q('select')){
    check(rect('select').height>=44,'select target');
    q('select').value='54'; check(q('select').value==='54','option lost');
}
button.focus();await frame();
check(rect('.single_add_to_cart_button').bottom<=innerHeight+1,'unreachable cart action');
 """


def notice(identity, href, marker='ng-cart-success-link ng-quick-view-success-link'):
    action = '' if href is None else f'<a class="button wc-forward {marker}" href="{href}">سبد خرید</a>'
    return f"""<div id="{identity}" role="alert" class="woocommerce-message message-wrapper">
    <div class="message-container">محصول به سبد خرید شما اضافه شد. {action}</div></div>"""


unrelated_notices = (
    '<div class="woocommerce-error" role="alert">محصول موجود نیست.</div>'
    + notice('other-add', '/basket/', 'ng-cart-success-link')
    + notice('unrelated', '/basket/', '')
)
native_result = (
    '<script>window.wc_add_to_cart_params = {cart_url:"/basket/?view=current"};</script>'
    '<div class="woocommerce-notices-wrapper">' + notice('native-success', '/basket/?view=current') + '</div>'
    + unrelated_notices + listing()
)
native_checks = """
const popup=q('.ng-cart-popup'), link=popup?.querySelector('a');
check(document.querySelectorAll('.ng-cart-popup').length===1 && popup.id==='native-success','one confirmed POST notice');
check(link?.href===location.origin+'/basket/?view=current' && link.textContent==='مشاهده سبد خرید','native basket action');
check(getComputedStyle(popup).position==='fixed' && popup.querySelector('[role=status]').textContent.includes('اضافه شد'),'floating status');
check(q('.woocommerce-error').getAttribute('role')==='alert' && q('#other-add').getAttribute('role')==='alert'
    && q('#unrelated').getAttribute('role')==='alert','unchanged inline notices');
await new Promise(resolve=>setTimeout(resolve,7800));
check(!q('.ng-cart-popup') && q('.woocommerce-error') && q('#unrelated'),'timeout dismisses only popup');
"""


def interactive(inside=False, cart='/basket/'):
    dialog = json.dumps(popup(inside=inside, variable=False).removeprefix(base))
    return listing() + unrelated_notices + f"""
    <script>
    const handlers = {{}};
    window.jQuery = () => ({{on: (name, fn) => {{handlers[name.split('.')[0]]=fn;}}}});
    window.wc_add_to_cart_params = {{cart_url: {json.dumps(cart)}}};
    window.requestAnimationFrame = fn => setTimeout(() => fn(performance.now()),16);
    window.cancelAnimationFrame = clearTimeout;
    const opener=q('.quick-view');
    // Model the parent's open/afterClose DOM and focus transitions, not Woo requests.
    opener.addEventListener('click', event => {{
        event.preventDefault();
        opener.setAttribute('aria-expanded','true');
        document.body.insertAdjacentHTML('beforeend', {dialog});
        q('.mfp-close').addEventListener('click', () => {{
            opener.setAttribute('aria-expanded','false');
            q('.mfp-wrap').remove();
            q('.mfp-bg').remove();
            const title=q('.product-title a');
            title.tabIndex=-1;
            title.focus();
        }});
        q('.mfp-wrap').focus();
    }});
    document.addEventListener('keyup', event => {{
        if (event.key==='Escape') q('.mfp-close')?.click();
    }});
    </script>
    """


dialog_checks = """
const key = (element, key, shiftKey=false, type='keydown') =>
    element.dispatchEvent(new KeyboardEvent(type,{key,shiftKey,bubbles:true,cancelable:true}));
opener.focus();
check(!key(opener,' '),'Space opens native trigger');
await frame();
const wrap=q('.mfp-wrap'), close=q('.mfp-close');
check(wrap?.getAttribute('aria-modal')==='true' && wrap.getAttribute('role')==='dialog','Quick View semantics');
check(document.getElementById(wrap.getAttribute('aria-labelledby'))===q('.product-lightbox h1'),'named from product title');
check(close.getAttribute('title')==='بستن' && close.getAttribute('aria-label').startsWith('بستن'),'localized close');
check(wrap.contains(document.activeElement),'initial focus is inside');
const stops=[...wrap.querySelectorAll('a[href], input, button')];
stops[0].focus();
check(!key(stops[0],'Tab',true) && document.activeElement===stops.at(-1),'reverse Tab wraps');
check(!key(stops.at(-1),'Tab') && document.activeElement===stops[0],'forward Tab wraps');
const form=q('form.cart'), button=q('.single_add_to_cart_button');
const data=new FormData(form,button);
check(form.method==='post' && form.getAttribute('action')==='' && data.get('quantity')==='1'
    && data.get('add-to-cart')==='7' && data.get('ng_quick_view')==='1','native POST fields and originating form');
const other=document.createElement('form');
other.method='post'; document.body.append(other);
check(!new FormData(other).has('ng_quick_view'),'other forms not tagged');
key(document.activeElement,'Escape',false,'keyup');
await frame();
check(!q('.mfp-wrap') && document.activeElement===opener && opener.getAttribute('aria-expanded')==='false','Escape restores opener');
opener.click(); await frame(); q('.mfp-close').click(); await frame();
check(document.activeElement===opener,'click dismissal restores opener');
"""


ajax_checks = """
opener.click(); await frame();
const button=q('.single_add_to_cart_button');
const fragments={'div.widget_shopping_cart_content':'<div class="widget_shopping_cart_content"></div>'};
const added=(control, result=fragments, hash='cart-hash') => handlers.added_to_cart(null,result,hash,[control]);
const unrelated=document.createElement('button');
unrelated.className='single_add_to_cart_button'; q('#main').append(unrelated);
added(unrelated);
added(button, {}, '');
button.classList.add('disabled', 'loading');
button.disabled=true;
added(button, {}, '');
await frame();
check(!q('.ng-cart-popup') && q('.mfp-wrap'),'unrelated or unconfirmed add ignored');
// An extension can leave the submit button disabled or loading even after
// Woo delivers confirmed fragments and cart hash.
added(button); added(button);
await frame(); await frame();
"""


def previews():
    run(listing(photo=True), listing_checks, 620, root/'evidence/rc10-listing.png', 498, 1600)
    run(popup(photo=True), popup_checks.split("button.focus();")[0],
        1040, root/'evidence/rc10-modal.png', 610, 1600)


if __name__ == '__main__':
    for width in (320, 390, 480, 550, 768, 849, 850, 1024, 1440):
        run(listing(long=True), listing_checks, width, budget=1600)
        run(popup(), popup_checks, width, height=610, budget=1200)
    for width in (360, 850, 1280):
        run(popup(inside=True, variable=False), popup_checks, width, height=520, budget=1200)
    run(native_result, native_checks, 1024)
    for href in (None, '', '#', '/not-the-basket/', '//unrelated.invalid/basket/'):
        run('<script>window.wc_add_to_cart_params={cart_url:"/basket/"};</script>'
            + notice('unchanged', href) + unrelated_notices + listing(), """
            check(!q('.ng-cart-popup') && q('#unchanged').getAttribute('role')==='alert'
                && q('.woocommerce-error'),'no popup without a verified basket action');
        """, 1024)
    for inside in (False, True):
        run(interactive(inside), dialog_checks, 1024, budget=1800)
    run(interactive(), ajax_checks + """
        const popup = q('.ng-cart-popup');
        check(document.querySelectorAll('.ng-cart-popup').length===1 && popup.querySelector('a').pathname==='/basket/','one AJAX popup');
        check(!q('.mfp-wrap') && document.activeElement===opener,'AJAX closes Quick View and restores opener');
        check(q('#other-add').getAttribute('role')==='alert' && q('.woocommerce-error'),'AJAX leaves inline notices');
        popup.querySelector('button').click();
        check(!q('.ng-cart-popup'),'manual popup dismissal');
    """, 1024, budget=1800)
    run(interactive(cart=None), ajax_checks + """
        check(!q('.ng-cart-popup') && q('.mfp-wrap'),'missing Woo cart action does not invent a link or close dialog');
    """, 1024, budget=1800)
    run(base + '<div class="mfp-wrap mfp-ready"><div class="mfp-container"><div class="mfp-content">'
        '<div class="lightbox-content account-login"></div></div></div>' + close + '</div>'
        '<nav class="woocommerce-pagination woocommerce-pagination--without-numbers ng-ac-pagination">'
        '<a href="/orders/" class="button">قبلی</a></nav>', """
        check(getComputedStyle(q('.mfp-close')).mixBlendMode==='difference','other overlay changed');
        check(getComputedStyle(q('.account-login')).borderRadius==='0px','account panel changed');
        check(!q('.mfp-wrap').hasAttribute('aria-modal') && q('.mfp-close').outerHTML.includes('بستن'),
            'other lightbox semantics unchanged');
        check(getComputedStyle(q('.ng-ac-pagination a')).fontFamily!=='NgVazir, Tahoma, sans-serif' ||
            getComputedStyle(q('.ng-ac-pagination a')).borderRadius!=='12px','nonnumbered navigation changed');
    """, 390)
