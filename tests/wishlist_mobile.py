"""Loopback YITH table/list checks; live installed plugin markup needs staging verification."""
from pathlib import Path
from zipfile import ZipFile
from mobile_feedback import parent, run

root = Path(__file__).resolve().parents[1]
account_css = (root / "noghravi-child/assets/ng/account.css").read_text()
with ZipFile(parent) as archive:
    parent_css = archive.read(
        "flatsome/inc/integrations/wc-yith-wishlist/wishlist.css"
    ).decode()

hidden_price = """
@media(max-width:768px) {
  .ng-site .wishlist_table .product-price { display:none; }
  .wishlist_table .product-remove a.remove { position:absolute; top:0; right:0; }
}
"""
price = """<span class="woocommerce-Price-amount amount"><bdi>۱۱٬۰۰۰٬۰۰۰&nbsp;
<span class="woocommerce-Price-currencySymbol">تومان</span></bdi></span>"""
table = f"""
<div id="yith-wcwl-form"><table class="wishlist_table">
 <thead><tr><th>تصویر</th><th>نام محصول</th><th>قیمت واحد</th>
 <th>وضعیت موجودی</th><th>افزودن به سبد خرید</th><th>حذف</th></tr></thead>
 <tbody><tr>
  <td class="product-thumbnail"><img width="80" height="80" alt="" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="></td>
  <td class="product-name"><a href="/product/">انگشتر نقره نگین‌دار (آزمایشی) با عنوان بلند</a></td>
  <td class="product-price">{price}</td><td class="product-stock-status"><span>موجود</span></td>
  <td class="product-add-to-cart"><a href="/cart/">افزودن به سبد خرید</a></td>
  <td class="product-remove"><a class="remove remove_from_wishlist" href="#" aria-label="حذف">×</a></td>
 </tr></tbody>
</table></div>
"""
listing = f"""
<ul class="wishlist_table mobile">
 <li id="yith-wcwl-row-42">
  <div class="item-wrapper">
   <div class="product-thumbnail"><img width="80" height="80" alt="" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="></div>
   <div class="item-details">
    <div class="product-name"><a href="/product/">انگشتر نقره نگین‌دار (آزمایشی) با عنوان بلند</a></div>
    <div class="product-price">{price}</div><div class="product-stock-status">موجود</div>
   </div>
  </div>
  <div class="additional-info-wrapper"><div class="product-add-to-cart"><a class="button add_to_cart_button" href="/cart/">افزودن به سبد خرید</a></div></div>
   <div class="product-remove"><a href="#" aria-label="حذف"><i aria-hidden="true"></i></a></div>
 </li>
</ul>
"""
share = """<div class="ng-product-share ng-product-share--wishlist">
 <div class="ng-product-share__actions"><button class="ng-product-share__action">پیوند</button>
 <button class="ng-product-share__action">توییتر</button></div></div>"""
shared_checks = """
const priceNode=q('.product-price .woocommerce-Price-amount bdi');
const priceCell=q('.product-price'), priceBox=priceCell.getBoundingClientRect();
const rowBox=q('.wishlist_table.mobile') ? q('.wishlist_table.mobile li').getBoundingClientRect() :
            q('table.wishlist_table tbody tr').getBoundingClientRect();
const row=q('.wishlist_table.mobile') ? q('.wishlist_table.mobile li') :
          q('table.wishlist_table tbody tr');
check(getComputedStyle(row).display==='grid','wishlist row is not a grid');
check(!!priceNode && priceBox.width>0 && priceBox.height>0 &&
      getComputedStyle(priceCell).display!=='none' &&
      getComputedStyle(priceCell).visibility==='visible' &&
      priceNode.textContent.includes('۱۱٬۰۰۰٬۰۰۰') &&
      priceNode.textContent.includes('تومان'),'unit price complete');
const bdiBox=priceNode.getBoundingClientRect();
check(bdiBox.width>0 && bdiBox.height>0 && bdiBox.left>=rowBox.left-1 &&
      bdiBox.right<=rowBox.right+1 && bdiBox.top>=rowBox.top-1 &&
      bdiBox.bottom<=rowBox.bottom+1,'price clipped outside row');
check(priceNode.scrollWidth<=priceNode.clientWidth+1,'price text clipped');
check(q('.product-name').offsetWidth>0 && q('.product-stock-status').offsetWidth>0,'title and stock readable');
const thumbnail=rect('.product-thumbnail'),remove=rect('.product-remove a');
check(remove.right<=thumbnail.left || remove.left>=thumbnail.right,'remove overlaps photo');
for (const selector of ['.product-add-to-cart a','.product-remove a']) {
 const target=q(selector), r=target.getBoundingClientRect();
 check(r.width>=44 && r.height>=44,selector+' 44px bounds');
 const hit=document.elementFromPoint(r.left+r.width/2,r.top+r.height/2);
 check(hit===target || target.contains(hit),selector+' hit testing');
 target.focus();
 check(document.activeElement===target,selector+' keyboard focus');
}
check(q('.ng-product-share__actions').offsetWidth>0,'share row remains visible');
check(document.documentElement.scrollWidth<=innerWidth,'horizontal overflow');
"""

if __name__ == "__main__":
    # Include exact parent YITH stylesheet plus the account override in each fixture.
    css = "<style>" + parent_css + hidden_price + account_css + "</style>"
    for width in (320, 390, 480):
        run(css + table + share, shared_checks, width)
        run(css + listing + share, shared_checks, width)
    run(css + table + share, """
      check(getComputedStyle(q('.product-price')).display!=='none','desktop price hidden');
      check(q('.product-add-to-cart a').getBoundingClientRect().width>0,'desktop cart action absent');
      check(q('.ng-product-share__actions').offsetWidth>0,'desktop share row hidden');
    """, 1440)
    run(css + listing + share, """
      check(getComputedStyle(q('.product-price')).display!=='none','desktop list price hidden');
      check(q('.ng-product-share__actions').offsetWidth>0,'desktop list share row hidden');
    """, 1440)
