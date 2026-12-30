"""Loopback Chrome: simulate the Woo Blocks cart selectors and YITH replacement HTML.
These are not a PHP execution, checkout, or an authenticated staging capture.
"""
import base64
import re
from zipfile import ZipFile
from mobile_feedback import root, run, share, theme

paths = dict(re.findall(r"'([a-z]+)'\s*=>\s*'(<[^']+)'", (theme / 'inc/icons.php').read_text()))
badge = '<b class="ng-count ng-cart-count" aria-live="polite">۱</b>'
dock = '<nav class="ng-dock">'
for icon, text in zip(('home', 'grid', 'bag', 'heart', 'user'),
                      ('خانه', 'دسته‌بندی', 'سبد خرید', 'علاقه‌مندی‌ها', 'حساب من')):
    attrs = 'aria-current="page" href="/cart/"' if icon == 'bag' else ''
    dock += f'<a {attrs}><svg class="ng-icon" width="22" height="22" stroke-width="1.7" viewBox="0 0 24 24">{paths[icon]}</svg>'
    dock += (badge if icon == 'bag' else '') + text + '</a>'
dock += '</nav>'

state = """
<script>
document.body.classList.add('woocommerce-cart');
const currency={currency_code:'IRT',currency_symbol:'تومان',currency_minor_unit:0};
const item={key:'test_07',permalink:location.origin+'/ring/',quantity:2,
    prices:{...currency,price:'11000000',regular_price:'12000000'},
    totals:{...currency,line_subtotal:'22000000',line_subtotal_tax:'0'}};
let cart={itemsCount:2,items:[item],totals:{...currency,total_price:'22000000'}};
let resolved=true, pending=false, stale=false, failed=false, notify, filters, fragments;
const selectors={getCartData:()=>cart,isCartDataStale:()=>stale, hasPendingItemsOperations:()=>pending,
    hasFinishedResolution:(key,args)=>key==='getCartData' && args.length===0 && resolved,
    hasResolutionFailed:()=>failed};
window.wp={data:{select:name=>name==='wc/store/cart'?selectors:null,
    subscribe:(listener,name)=>{if(name==='wc/store/cart')notify=listener;}}};
window.wc={blocksCheckout:{registerCheckoutFilters:(ns,options)=>filters=options}};
window.jQuery=()=>({on:(name,fn)=>{if(name.includes('wc_fragments_loaded'))fragments=fn;}});
window.ngCartDisplay={includingTax:'no'};
</script>
"""

style = """<style>
#main{padding:24px 15px;max-width:900px;margin:auto}
h1{text-align:center;font-size:23px;padding:18px}
.wc-block-cart{container-type:inline-size}
.wc-block-cart-items td{padding:0;vertical-align:top;border:0}
.wc-block-cart-item__image{width:80px}
.wc-block-cart-item__total{text-align:left}
.wc-block-cart-item__quantity{max-width:145px;margin-top:8px}
.wc-block-cart-item__quantity input{margin:0;text-align:center;border-radius:6px;box-shadow:none}
.wc-block-components-totals-item{display:flex;justify-content:space-between;padding:18px 0;border-top:1px solid #ddd}
.wc-block-components-totals-footer-item{font-weight:bold;font-size:18px}
@container (width < 700px) {
.wc-block-cart-items__row{display:grid;grid-template-columns:60px 132px;column-gap:12px}
.wc-block-cart-items td{width:auto}
.wc-block-cart-item__image{grid-column:1;grid-row:1}
.wc-block-cart-item__product{grid-column:2/4;grid-row:1}
.wc-block-cart-item__total{grid-row:1}
}
</style>"""

cart_html = """<main id="main"><h1>سبد خرید</h1>
<div class="wp-block-woocommerce-cart"><div class="wc-block-cart">
<table class="wc-block-cart-items"><tbody><tr class="wc-block-cart-items__row">
<td class="wc-block-cart-item__image"><a href="/ring/"><img src="IMAGE" alt=""></a></td>
<td class="wc-block-cart-item__product"><strong>انگشتر نقره نگین (آزمایشی)</strong>
<div class="wc-block-cart-item__prices"><span class="wc-block-components-product-price">
<span class="wc-block-components-formatted-money-amount" id="unit"><bdi>۱۱&nbsp;<span>تومان</span></bdi></span></span></div>
<div class="wc-block-cart-item__quantity"><input class="wc-block-components-quantity-selector__input" value="2"></div></td>
<td class="wc-block-cart-item__total"><div class="wc-block-cart-item__total-price-and-sale-badge-wrapper">
<span class="wc-block-components-product-price"><span class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount" id="line">۲۲ تومان</span></span></div></td>
</tr></tbody></table>
<div class="wc-block-components-totals-item"><span>ارسال</span><span>رایگان</span></div>
<div class="wc-block-components-totals-item wc-block-components-totals-footer-item">
<span class="wc-block-components-totals-item__label">مجموع تقریبی</span>
<div class="wc-block-components-totals-item__value"><span id="grand" class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount"><bdi><span>تومان</span>&nbsp;22</bdi></span></div>
<div hidden class="wc-block-components-totals-item__description"><span id="tax" class="wc-block-formatted-money-amount">۲۲ تومان</span></div></div>
</div></div></main>"""


def fixture(photo=False):
    image = 'data:image/svg+xml;base64,' + base64.b64encode(b'<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"/>').decode()
    if photo:
        with ZipFile(root.parent / 'staging-only/noghravi-staging-content.zip') as archive:
            image = 'data:image/webp;base64,' + base64.b64encode(archive.read('media/ng-test-07.webp')).decode()
    return state + style + '<a hidden>' + badge + '</a>' + cart_html.replace('IMAGE', image) + dock


initial = """
const allBadges=text=>[...document.querySelectorAll('b.ng-cart-count')].every(b=>b.textContent===text);
const clear=()=>q('.ng-dock b').textContent==='' && getComputedStyle(q('.ng-dock b')).display==='none';
const shows=(id,price)=>q('#'+id).textContent.includes(price);
check(allBadges('۲'),'initial count');
check(shows('unit','11٬000٬000') && shows('line','22٬000٬000') && shows('grand','22٬000٬000'),'full amounts');
check(q('#grand bdi span').textContent==='تومان' && shows('tax','۲۲'),'currency markup/tax changed');
check(q('.wc-block-cart-item__quantity input').value==='2','form changed');
for (const id of ['#unit','#line','#grand']) {
    const b=rect(id);
    check(b.width>50 && b.left>=0 && b.right<=innerWidth && b.height<38,'amount not visible '+id);
}
if(innerWidth<=480) check(rect('#line').top>=rect('.wc-block-cart-item__quantity').bottom,'line overlaps controls');
"""
changes = """
const row=q('tr'),qty=q('input'),original=JSON.stringify(cart);
const tag=filters.cartItemClass('existing',{}, {cartItem:item,context:'cart'});
check(tag==='existing ng-line-test_07','row key filter');
row.className+=' '+tag;
q('.wc-block-cart-item__image a').href='/other/';
q('#line').textContent='22 تومان'; await frame();
check(shows('line','22٬000٬000') && JSON.stringify(cart)===original,'row replacement or amount mutation');
pending=true;item.quantity=1;cart.itemsCount=1;qty.value='1';notify();await frame();
check(allBadges('۲'),'optimistic quantity');
pending=false;item.totals.line_subtotal='11000000';cart.totals.total_price='10500900';
q('#line').textContent='11 تومان';q('#grand').textContent='10 تومان';notify();await frame();
check(allBadges('۱') && shows('line','11٬000٬000') && shows('grand','10٬500٬900'),'quantity or coupon total');
q('.ng-dock b').textContent='۲';fragments();await frame();
check(allBadges('۱'),'stale fragments');
const saved=cart;
cart={items:[],itemsCount:0};
for (const key of ['unresolved','failed','stale']) {
    resolved=key!=='unresolved';failed=key==='failed';stale=key==='stale';notify();await frame();
    check(allBadges('۱'),'cleared on '+key);
}
stale=false;notify();await frame();
check(clear() && allBadges('') && q('.ng-dock a[href]').pathname==='/cart/','empty badge or link');
check(q('.ng-dock a[href]').getAttribute('aria-label').includes('خالی') && q('[role=status]').textContent.includes('خالی'),'empty status');
cart=saved;notify();await frame();
check(allBadges('۱'),'undo remove');
"""
edge = """
ngCartDisplay.includingTax='yes';item.totals.line_subtotal_tax='1653210';
q('#line').textContent='23 تومان';notify();await frame();
check(shows('line','23٬653٬210'),'inclusive tax');
cart.totals.total_price='22';q('#grand').textContent='22 تومان';notify();await frame();
check(q('#grand').textContent==='22 تومان','invented zeros');
cart.totals.total_price='2212345678';cart.totals.currency_minor_unit=2;notify();await frame();
check(shows('grand','22٬123٬456٫78'),'minor units');
for (const invalid of ['22,000,000', '-2212345', undefined, '22.5']) {
    cart.totals.total_price=invalid;q('#grand').textContent='22 تومان';notify();await frame();
    check(q('#grand').textContent==='22 تومان','malformed data');
}
item.prices.price='11000000';q('#unit').textContent='11 ریال';notify();await frame();
check(shows('unit','11 ریال'),'currency mismatch');
cart.items.push({...item,key:'other'});cart.itemsCount=4;
q('#unit').textContent='11 تومان';notify();await frame();
check(shows('unit','11 تومان') && allBadges('۴'),'ambiguous permalink');
q('tr').classList.add('ng-line-test_07');
q('#unit').insertAdjacentHTML('beforebegin','<del><span class="wc-block-formatted-money-amount">12 تومان</span></del>');
await frame();
check(shows('unit','11٬000٬000') && q('del').textContent==='12٬000٬000 تومان','sale prices');
"""

wishlist = '<main id="main" style="padding:18px"><h1>لیست علاقه مندی های من</h1><div class="yith_wcwl_wishlist_footer">' + share.replace(
    'class="ng-product-share"', 'class="ng-product-share ng-product-share--wishlist" data-ng-share-subject="فهرست علاقه‌مندی‌ها"'
).replace('?p=42', '?page_id=5&amp;wishlist_token=demo') + '</div></main>'
wish_check = """
const actions=()=>[...document.querySelectorAll('.ng-product-share__action')];
const buttons=actions(), first=buttons[0].getBoundingClientRect(),last=buttons.at(-1).getBoundingClientRect();
check(buttons.length===5 && buttons.every(b=>b.offsetWidth>=44 && b.offsetHeight>=44 && b.offsetTop===buttons[0].offsetTop),'wishlist sizing');
check(Math.abs(first.right+last.left-innerWidth)<2,'wishlist centered');
check(!opened.length && !copied.length,'passive sharing');
buttons[4].click();await frame();
check(copied[0]==='https://store.invalid/?page_id=5&wishlist_token=demo','list URL');
const group=q('.ng-product-share');
group.outerHTML=group.outerHTML.replace('wishlist_token=demo','wishlist_token=new');
await frame();actions()[2].click();await frame();
check(copied.length===2 && copied[1].endsWith('wishlist_token=new'),'AJAX copy');
check(q('.ng-product-share__status').textContent.includes('فهرست') && q('.ng-product-share__status').textContent.includes('اینستاگرام'),'wishlist instructions');
"""

def previews():
    """Local component previews, not live page captures."""
    from cart_feedback import cart_body
    no_bar = '<style>html::-webkit-scrollbar{display:none}</style>'
    filled = fixture(True)
    run(no_bar + filled, initial, 390, root / 'evidence/rc9-cart.png', 490, 900, True)
    empty = cart_body(False, True)
    fragment = empty.split('<div class="wp-block-woocommerce-cart">', 1)[1].split('</div><div class="wp-block-button" hidden>', 1)[0]
    block_styles = empty[empty.index('<style>'):empty.index('</style>')+8]
    run(no_bar + block_styles + filled, initial + changes + 'cart={items:[],itemsCount:0};notify();' +
        'q(".wp-block-woocommerce-cart").innerHTML=`' + fragment + '`;' +
        'await frame();check(clear(),"stale badge");',
        390, root / 'evidence/rc9-empty.png', 720, 1000, True)
    run(no_bar + wishlist, '', 390, root / 'evidence/rc9-wishlist.png', 158, 900)


if __name__ == '__main__':
    for width in (320, 390, 480, 481, 768, 849, 850, 1440):
        run(fixture(), initial + changes, width, budget=1500, cart=True)
        run(wishlist, wish_check, width, budget=1000)
    run(fixture(), initial + edge, 360, budget=1500, cart=True)
