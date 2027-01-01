"""Loopback checks for a populated native drawer and duplicate YITH placement."""
from mobile_feedback import run

catalog = """
<script>document.body.classList.add('ng-catalog')</script>
<div class="category-filtering category-filter-row show-for-medium">
 <a class="filter-button" href="#" data-open="#shop-sidebar" aria-controls="shop-sidebar"><strong>فیلتر</strong></a>
 <div class="inline-block"> </div>
</div>
<div id="shop-sidebar"><aside class="widget"></aside></div>
<main id="main"><div class="ng-catalog-toolbar">
 <details class="ng-filters">
  <summary class="ng-filter-toggle">فیلتر</summary>
  <form class="ng-filter-form" action="/shop/">
   <input name="min_price"><input name="max_price">
   <input type="checkbox" name="ng_stock" value="1" checked>
  </form>
 </details>
</div></main>
<script>
const original=q('.filter-button');
let drawerClicks=0;original.addEventListener('click',e=>{e.preventDefault();drawerClicks++});
</script>
"""

checks = """
check(!original.offsetWidth && q('.ng-filter-toggle').offsetHeight>=44,'one initial filter');
check(q('.ng-filter-form a')===original,'original link moved');
q('summary').click();await frame();
if(innerWidth<850){
    check(original.offsetHeight>=44 && original.getAttribute('aria-controls')==='shop-sidebar','drawer accessibility');
    original.click();check(drawerClicks===1,'native binding retained');
} else check(!original.offsetWidth,'desktop sidebar trigger stays hidden');
check(new FormData(q('form')).get('ng_stock')==='1','stock intact');
check(document.documentElement.scrollWidth<=innerWidth,'open form width');
"""

product = """
<script>document.body.classList.add('single-product')</script>
<div class="ng-product-subhead"><div class="ng-product-subhead-wishlist"></div></div>
<main id="main" class="product-main">
 <div class="product-gallery"><div class="ng-commerce-wishlist">
  <button type="button" class="wishlist-button">قلب</button>
  <div class="wishlist-popup"><div class="yith-wcwl-add-to-wishlist--single add-to-wishlist-53">
   <a href="/wishlist/">ذخیره</a></div></div>
 </div></div>
 <div class="product-summary">
  <div class="yith-wcwl-add-to-wishlist--single add-to-wishlist-53">تکراری</div>
  <div class="yith-wcwl-add-to-wishlist--single add-to-wishlist-12">سایر</div>
 </div>
</main>
"""

if __name__ == '__main__':
    for width in (320, 390, 849, 850, 1440):
        run(catalog, checks, width, filters=True)
    run(catalog.replace('class="widget"', ''), "check(!original.closest('form') && original.offsetWidth,'unknown drawer');", 390, filters=True)
    run(catalog.replace('inline-block"> ', 'inline-block"><a>Active</a>'), checks +
        "check(q('.category-filtering .inline-block a').offsetWidth,'active filters preserved');", 390, filters=True)
    for width in (390, 1440):
        run(product, """
        const extra=q('.product-summary .add-to-wishlist-53');
        check(q('.wishlist-button').offsetWidth && !extra.offsetWidth,'only primary heart');
        check(q('.add-to-wishlist-12').offsetWidth,'different item left alone');
        q('.wishlist-popup a').remove();await frame();
        check(extra.offsetWidth,'fallback when primary action gone');
        """, width)
