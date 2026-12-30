"""RC8 layout checks for the two Woo empty-cart layouts and localized amounts."""
import base64
from zipfile import ZipFile
from mobile_feedback import run, root, flatsome_product

samples = [
    "12, 345, 678", "12,\u200f 345,\u200f 678", "۱۲٬ ۳۴۵٬ ۶۷۸", "12، 345، 678",
    "12,345,678", "12٬345٬678", "۱۲٬۳۴۵٬۶۷۸", "۱۲,۳۴۵,۶۷۸", "12,\u00a0345,\u202f678",
]
prices = '<main style="padding:16px;font-size:26px;font-weight:bold">' + ''.join(
    '<div class="price"><span class="woocommerce-Price-amount amount"><bdi>' + value +
    '&nbsp;<span class="woocommerce-Price-currencySymbol">تومان</span></bdi></span></div>'
    for value in samples
) + '</main>'

price_checks = """
for (const el of document.querySelectorAll('bdi')) {
    const digits=el.firstChild;
    check(['12٬345٬678','۱۲٬۳۴۵٬۶۷۸'].includes(digits.data.trim()),'normalized '+digits.data);
    // Verify visual digit order and separator widths, not just textContent.
    const range=document.createRange();
    const boxes=Array.from({length:10},(_,i)=>{
        range.setStart(digits,i);range.setEnd(digits,i+1);return range.getBoundingClientRect();
    });
    check(boxes.every((r,i)=>i===0 || r.x>boxes[i-1].x),'reversed grouping');
    check([2,6].every(i=>boxes[i].width < 0.32*parseFloat(getComputedStyle(el).fontSize)),'wide separator');
}
"""

def cart_body(collection=False, photos=False):
    head = """<script>document.body.classList.add('woocommerce-cart')</script>
    <style>
    .wc-block-grid__products,.wc-block-product-template.is-flex-container {display:flex;flex-wrap:wrap;list-style:none;padding:0;margin:0 -8px 16px}
    .wc-block-grid.has-4-columns .wc-block-grid__product {flex:1 0 25%;max-width:25%;border:8px solid transparent;text-align:center}
    .wc-block-product-template.is-flex-container.columns-4>li {width:calc(25% - 1em)}
    .wp-block-button__link {background:#32373c;color:white;border-radius:9999px;padding:calc(.667em + 2px) calc(1.333em + 2px);display:inline-block}
    .has-text-align-center {text-align:center}
    </style>
    <main id="main" style="padding:12px">
    <div class="wp-block-woocommerce-cart"><div class="wp-block-woocommerce-empty-cart-block">
    <h2 class="wp-block-heading has-text-align-center wc-block-cart__empty-cart__title with-empty-cart-icon">سبد خرید شما خالی است</h2>
    <div class="wp-block-buttons is-content-justification-center is-layout-flex">
    <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/shop/">بازگشت به فروشگاه</a></div></div>
    <h2 class="wp-block-heading has-text-align-center">تازه در فروشگاه</h2>"""
    if collection:
        head += '<div class="wp-block-woocommerce-product-collection"><ul class="wc-block-product-template wp-block-woocommerce-product-template is-flex-container columns-4">'
    else:
        head += '<div class="wc-block-grid wp-block-product-new has-4-columns"><ul class="wc-block-grid__products">'
    names = ["دستبند نقره مروارید", "انگشتر نقره یاس", "گردنبند نقره آوا", "گوشواره نقره ترانه"]
    for pos, name in enumerate(names):
        image = 'data:image/svg+xml;base64,' + base64.b64encode(b'<svg xmlns="http://www.w3.org/2000/svg" width="300" height="360"/>').decode()
        if photos:
            with ZipFile(root.parent / "staging-only/noghravi-staging-content.zip") as z:
                image = "data:image/webp;base64," + base64.b64encode(z.read(f"media/ng-test-{16-pos:02d}.webp")).decode()
        price = f'<span class="woocommerce-Price-amount amount"><bdi>{[10,19,12,16][pos]}, 000, 000&nbsp;<span class="woocommerce-Price-currencySymbol">تومان</span></bdi></span>'
        if collection:
            head += f"""<li class="wc-block-product product type-product">
            <div class="wc-block-components-product-image wp-block-woocommerce-product-image"><a href="/product/"><img src="{image}" width="300" height="360"></a></div>
            <h2 class="wp-block-post-title has-text-align-center"><a href="/product/">{name}</a></h2>
            <div class="wp-block-woocommerce-product-price"><div class="wc-block-components-product-price">{price}</div></div>
            <div class="wp-block-button wc-block-components-product-button wp-block-woocommerce-product-button">
            <button type="button" class="wp-block-button__link wp-element-button wc-block-components-product-button__button">افزودن به سبد خرید</button></div></li>"""
        else:
            head += f"""<li class="wc-block-grid__product"><a class="wc-block-grid__product-link" href="/product/">
            <div class="wc-block-grid__product-image"><img src="{image}" width="300" height="360"></div>
            <div class="wc-block-grid__product-title">{name}</div></a>
            <div class="wc-block-grid__product-price price">{price}</div>
            <div class="wp-block-button wc-block-grid__product-add-to-cart"><a class="wp-block-button__link add_to_cart_button ajax_add_to_cart" href="/?add-to-cart=1">افزودن به سبد خرید</a></div></li>"""
    return head + '</ul></div></div></div><div class="wp-block-button" hidden><a class="wp-block-button__link" id="unrelated">سایر</a></div></main>'


def previews():
    """Optional component captures; needs staging-only photos and Pillow."""
    for collection, width, height, name in [(False, 390, 975, 'phone'), (True, 1200, 735, 'desktop')]:
        run(cart_body(collection, True),
            "check([...document.querySelectorAll('li img')].every(im=>im.naturalWidth>0),'photos');",
            width, root / f'evidence/rc8-empty-{name}.png', height, cart=True)

cart_checks = """
const cards=[...document.querySelectorAll('#main li')];
const cols=innerWidth>=850?4:innerWidth>480?3:2;
check(cards.length===4 && cards.filter(c=>c.offsetTop===cards[0].offsetTop).length===cols,'grid columns');
for (const card of cards) {
    const box=card.getBoundingClientRect();
    const image=card.querySelector('img').getBoundingClientRect();
    const action=card.querySelector('.wp-block-button__link');
    check(parseFloat(getComputedStyle(card).borderTopLeftRadius)>=12,'card border radius');
    check(image.left>=box.left-1 && image.right<=box.right+1 && image.width>box.width*.75,'image containment');
    check(action.offsetHeight>=44 && action.offsetWidth<=card.offsetWidth,'action size');
    check(getComputedStyle(action).backgroundColor==='rgb(128, 38, 64)','button color');
    check(card.scrollWidth<=card.clientWidth+1,'card content overflow');
    check(card.querySelector('bdi').textContent.includes('٬000٬000'),'grouping');
}
check(q('.wp-block-buttons a').getAttribute('href')==='/shop/','shop destination');
const back=rect('.wp-block-buttons a'),box=rect('.wp-block-woocommerce-empty-cart-block');
check(Math.abs(back.x+back.width/2-box.x-box.width/2)<2,'return-shop centering');
check(rect('.wp-block-buttons + h2').top - back.bottom >= 20,'return-shop gap');
check(getComputedStyle(q('#unrelated')).backgroundColor==='rgb(50, 55, 60)','unrelated button restyled');
const empty=q('.wp-block-woocommerce-empty-cart-block');
empty.style.display='none';
check(!empty.offsetHeight,'must not force empty state visible');
empty.style.display='';
"""

if __name__ == "__main__":
    run(prices, price_checks)
    run('<script>delete window.ngPriceFormat</script>' + prices, price_checks)
    run("""<script>ngPriceFormat.decimal=','; ngPriceFormat.group='.';</script>
        <span class="woocommerce-Price-amount">12.345,678</span>""",
        "check(q('.woocommerce-Price-amount').textContent==='12.345,678','decimal comma changed');")
    for places in ('0', '3'):
        run(f"""<script>window.ngPriceFormat={{decimal:',',group:', ',places:'{places}'}};</script>
            <div class="product-lightbox"><span class="woocommerce-Price-amount"><bdi>10, 000, 000&nbsp;<span>تومان</span></bdi></span></div>
            <div id="order_review"></div>
            <span class="woocommerce-Price-amount" id="decimal">1,234</span>
            <span class="woocommerce-Price-amount" id="small">22</span>
            <input class="woocommerce-Price-amount" value="11, 000, 000">""", """
            const zero=ngPriceFormat.places==='0';
            check(q('bdi').firstChild.data.trim()===(zero?'10٬000٬000':'10, 000, 000'),'quick price');
            q('#order_review').innerHTML='<span class="woocommerce-Price-amount">۲۱, ۰۰۰, ۰۰۰ تومان</span>';
            await frame();
            check(q('#order_review').textContent===(zero?'۲۱٬۰۰۰٬۰۰۰ تومان':'۲۱, ۰۰۰, ۰۰۰ تومان'),'updated checkout');
            check(q('#decimal').textContent==='1,234' && q('#small').textContent==='22','ambiguous or small value');
            check(q('input').value==='11, 000, 000','form mutation');
        """)
    marked = flatsome_product.replace('button wc-forward', 'button wc-forward ng-cart-success-link').replace(
        'به سبد خرید شما اضافه شد.', 'در سبد شماست.')
    run(marked, "check(q('.ng-cart-popup a')?.pathname==='/cart/','translated add success');", budget=800)
    for collection in (False, True):
        for width in (320, 390, 480, 481, 768, 849, 850, 1024, 1440):
            run(cart_body(collection), cart_checks, width, cart=True)
