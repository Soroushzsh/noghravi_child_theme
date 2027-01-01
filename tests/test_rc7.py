"""Verify storefront feedback updates against the parent and archived RC6/RC7.1."""
from pathlib import Path
import re
import unittest
from xml.etree import ElementTree
from zipfile import ZipFile

root = Path(__file__).resolve().parents[1]
slug = "noghravi-child/"


class Storefront(unittest.TestCase):
    def setUp(self):
        self.zip = ZipFile(root / "dist/noghravi-child.zip")
        self.addCleanup(self.zip.close)

    def text(self, path):
        return self.zip.read(slug + path).decode()

    def test_scoped_update(self):
        previous = root / "dist/rc6/noghravi-child.zip"
        if not previous.exists():
            self.skipTest("Original build workspace has the RC6 comparison archive")
        allowed = {"style.css", "template-parts/ng-footer.php", "inc/storefront.php",
                   "inc/footer.php", "inc/product-share.php", "assets/ng/wordmark.svg"}
        allowed.update(f"assets/ng/{name}.{ext}" for name in ("store", "commerce", "product-share")
                       for ext in ("css", "js"))
        with ZipFile(previous) as rc6, ZipFile(root / "dist/rc7.1/noghravi-child.zip") as rc7:
            self.assertFalse(set(rc6.namelist()) - set(rc7.namelist()))
            changed = {n[len(slug):] for n in rc7.namelist()
                       if n not in rc6.namelist() or rc6.read(n) != rc7.read(n)}
            self.assertEqual(changed, allowed)
            rc8 = ZipFile(root / "dist/rc8/noghravi-child.zip")
            self.addCleanup(rc8.close)
            self.assertFalse(set(rc7.namelist()) - set(rc8.namelist()))
            changed = {n[len(slug):] for n in rc8.namelist()
                       if n not in rc7.namelist() or rc7.read(n) != rc8.read(n)}
            self.assertEqual(changed, {"style.css", "inc/commerce.php", "assets/ng/commerce.js",
                                       "assets/ng/store.css", "assets/ng/store.js", "assets/ng/empty-cart.css"})
            rc9 = ZipFile(root / "dist/rc9/noghravi-child.zip")
            self.addCleanup(rc9.close)
            self.assertFalse(set(rc8.namelist()) - set(rc9.namelist()))
            changed = {n[len(slug):] for n in rc9.namelist()
                       if n not in rc8.namelist() or rc8.read(n) != rc9.read(n)}
            self.assertEqual(changed, {"style.css", "inc/commerce.php", "assets/ng/commerce.css",
                                       "assets/ng/cart-block.js", "inc/product-share.php", "woocommerce/share.php",
                                       "assets/ng/product-share.js", "assets/ng/product-share.css"})
            rc10 = ZipFile(root / "dist/rc10/noghravi-child.zip")
            self.addCleanup(rc10.close)
            self.assertFalse(set(rc9.namelist()) - set(rc10.namelist()))
            changed = {n[len(slug):] for n in rc10.namelist()
                       if n not in rc9.namelist() or rc9.read(n) != rc10.read(n)}
            self.assertEqual(changed, {"style.css", "assets/ng/commerce.css"})
            rc11 = ZipFile(root / "dist/rc11/noghravi-child.zip")
            self.addCleanup(rc11.close)
            self.assertEqual(set(rc10.namelist()), set(rc11.namelist()))
            changed = {n[len(slug):] for n in rc11.namelist() if rc10.read(n) != rc11.read(n)}
            self.assertEqual(changed, {"style.css", "inc/commerce.php", "inc/storefront.php",
                                       "assets/ng/commerce.css", "assets/ng/commerce.js",
                                       "assets/ng/store.js", "assets/ng/account.css"})
            rc12 = ZipFile(root / "dist/rc12/noghravi-child.zip")
            self.addCleanup(rc12.close)
            self.assertFalse(set(rc11.namelist()) - set(rc12.namelist()))
            changed = {n[len(slug):] for n in rc12.namelist()
                       if n not in rc11.namelist() or rc11.read(n) != rc12.read(n)}
            self.assertEqual(changed, {"style.css", "inc/commerce.php", "assets/ng/checkout.js",
                                       "assets/ng/commerce.css", "assets/ng/commerce.js", "assets/ng/account.css"})
            rc13 = ZipFile(root / "dist/rc13/noghravi-child.zip")
            self.addCleanup(rc13.close)
            self.assertFalse(set(rc12.namelist()) - set(rc13.namelist()))
            changed = {n[len(slug):] for n in rc13.namelist()
                       if n not in rc12.namelist() or rc12.read(n) != rc13.read(n)}
            self.assertEqual(changed, {"style.css", "inc/commerce.php", "assets/ng/commerce.js",
                                       "assets/ng/filters.css", "assets/ng/filters.js"})
            rc14 = ZipFile(root / "dist/rc14/noghravi-child.zip")
            self.addCleanup(rc14.close)
            self.assertEqual(set(rc13.namelist()), set(rc14.namelist()))
            changed = {n[len(slug):] for n in rc14.namelist() if rc13.read(n) != rc14.read(n)}
            self.assertEqual(changed, {"style.css", "inc/storefront.php", "inc/commerce.php",
                                       "assets/ng/filters.js", "assets/ng/checkout.js"})
            self.assertEqual(set(rc14.namelist()), set(self.zip.namelist()))
            changed = {n[len(slug):] for n in self.zip.namelist() if rc14.read(n) != self.zip.read(n)}
            self.assertEqual(changed, {"style.css", "assets/ng/filters.css"})

    def test_quick_view_and_pages(self):
        with ZipFile(root.parent / "current-theme/flatsome-fa.zip") as z:
            po = z.read("flatsome/languages/fa_IR.po").decode()
            self.assertIn('msgid "Quick View"\nmsgstr "مشاهده"', po)
            modal = z.read("flatsome/woocommerce/content-single-product-lightbox.php").decode()
            self.assertIn("product-lightbox-inner", modal)
            self.assertIn("product-quick-view-container", modal)
            pages = z.read("flatsome/woocommerce/loop/pagination.php").decode()
            self.assertIn("page-numbers nav-pagination", pages)
            self.assertIn("str_replace( 'page-numbers', 'page-number'", pages)
        css = self.text("assets/ng/commerce.css")
        for token in (".quick-view", ".product-lightbox", ".nav-pagination", ".mfp-close"):
            self.assertIn(token, css)

    def test_cart_read_only(self):
        js = self.text("assets/ng/cart-block.js")
        for token in ("wc/store/cart", "hasFinishedResolution", "data.subscribe", "itemsCount",
                      "currency_minor_unit", "line_subtotal", "total_price", "cartItemClass"):
            self.assertIn(token, js)
        self.assertNotRegex(js, r"\b(?:fetch|dispatch|parseInt|parseFloat)\(|\.innerHTML|localStorage|document\.cookie")
        self.assertIn("has_block( 'woocommerce/cart'", self.text("inc/commerce.php"))

    def test_yith_share(self):
        php = self.text("woocommerce/share.php")
        for token in ("has_privacy( 'private' )", "yith_wcwl_enable_share", "ng_is_same_origin_share_url",
                      "ng_render_share_controls( $share_link_url, true )", "$share_url_enabled"):
            self.assertIn(token, php)
        self.assertNotRegex(php, r"get_permalink|set_privacy|update_option|\$_(?:GET|REQUEST|POST|SERVER)")
        hooks = ["yith_wcwl_before_wishlist_share", "yith_wcwl_after_share_buttons", "yith_wcwl_after_wishlist_share"]
        with ZipFile(root.parent / "current-theme/flatsome-fa.zip") as z:
            baseline = z.read("flatsome/woocommerce/share.php").decode()
            for source in (php, baseline):
                self.assertEqual(re.findall(r"do_action\(\s*'(yith_wcwl_\w+)'", source), hooks)

    def test_flatsome_notice_position_and_ajax_contract(self):
        header = self.text("header.php")
        self.assertLess(header.index("do_action( 'flatsome_after_header' )"), header.index('<main id="main"'))
        with ZipFile(root.parent / "current-theme/flatsome-fa.zip") as z:
            parent = z.read("flatsome/inc/woocommerce/structure-wc-global.php").decode()
            self.assertIn("add_action( 'flatsome_after_header', 'flatsome_woocommerce_add_notice', 100 )", parent)
            self.assertIn("wc_print_notices()", parent)
            ajax = z.read("flatsome/assets/js/extensions/flatsome-ajax-add-to-cart-frontend.js").decode()
            self.assertIn('trigger("added_to_cart"', ajax)
        php = self.text("inc/commerce.php")
        self.assertIn("add_filter( 'wc_add_to_cart_message_html'", php)
        self.assertIn("ng-cart-success-link", php)
        self.assertIn("ng-cart-success-link", self.text("assets/ng/commerce.js"))
        self.assertIn("ng-quick-view-success-link", php)
        self.assertIn("ng_is_same_origin_share_url( $cart_url )", php)
        self.assertIn("wc_get_cart_url()", php)
        self.assertIn("ng_quick_view", self.text("assets/ng/commerce.js"))

    def test_cart_and_price_scope(self):
        php = self.text("inc/commerce.php")
        self.assertIn("render_block_woocommerce/empty-cart-block", php)
        self.assertIn("if ( is_cart() )", php)
        self.assertIn("wc_price_args", php)
        self.assertRegex(php, r"if \( empty\( \$args\['in_span'\] \).*?\{\s*return \$args;")
        self.assertNotRegex(php, r"update_option|set_price\(|woocommerce_product_get_price")
        css = self.text("assets/ng/empty-cart.css")
        self.assertIn(".wp-block-woocommerce-empty-cart-block", css)
        self.assertIn(".wc-block-grid__product", css)
        self.assertIn(".wc-block-product-template", css)

    def test_full_wordmark(self):
        old, new = (ElementTree.fromstring(self.text("assets/ng/" + name))
                    for name in ("0.svg", "wordmark.svg"))
        self.assertEqual([ElementTree.tostring(g) for g in old], [ElementTree.tostring(g) for g in new])
        left, top, width, height = map(float, new.attrib["viewBox"].split())
        # The supplied glyphs contain only absolute moves and cubic curves.
        for glyph in new.findall(".//{*}g[@transform]"):
            dx, dy = map(float, re.fullmatch(r"translate\(([\d.]+), ([\d.]+)\)", glyph.attrib["transform"]).groups())
            path = glyph.find(".//{*}path").attrib["d"]
            self.assertNotRegex(path, r"[^MCZ0-9.\s-]")
            coords = list(map(float, re.findall(r"-?[\d.]+", path)))
            self.assertTrue(all(left < dx + x < left + width for x in coords[::2]))
            self.assertTrue(all(top < dy + y < top + height for y in coords[1::2]))
        self.assertIn("object-fit:contain", self.text("assets/ng/store.css"))

    def test_parent_hooks(self):
        with ZipFile(root.parent / "current-theme/flatsome-fa.zip") as parent:
            header = parent.read("flatsome/inc/woocommerce/structure-wc-product-page-header.php").decode()
            page = parent.read("flatsome/inc/woocommerce/structure-wc-product-page.php").decode()
            product = self.text("inc/product-share.php")
            for source, hook, callback, priority in (
                (header, "woocommerce_single_product_summary", "flatsome_product_mobile_next_prev_nav", 7),
                (page, "woocommerce_share", "flatsome_product_share", 10),
            ):
                args = f"('{hook}','{callback}',{priority})"
                self.assertIn("add_action" + args, re.sub(r"\s+", "", source))
                self.assertIn("remove_action" + args, re.sub(r"\s+", "", product))
            self.assertIn("do_action( 'woocommerce_share' )", parent.read("flatsome/woocommerce/single-product/share.php").decode())
        self.assertIn("get_permalink( $product_id )", product)
        for endpoint in ("https://ble.ir/share?", "https://t.me/share/url?", "https://twitter.com/intent/tweet?"):
            self.assertIn(endpoint, product)
        self.assertNotRegex(product, r"\$_(?:GET|POST|REQUEST|SERVER)|wp_remote_")

    def test_footer_preserves_owner_content(self):
        source = self.text("inc/footer.php")
        self.assertNotRegex(source, r"update_option|set_theme_mod|delete_option|remove_all_actions|remove_all_filters")
        self.assertIn("get_theme_mod( 'footer_block' )", source)
        self.assertIn("get_theme_mod( 'ng_parent_footer' )", source)
        self.assertIn("ng_starter_footer_widgets( $widgets )", source)
        template = self.text("template-parts/ng-footer.php")
        self.assertIn("dynamic_sidebar( 'ng-licenses' )", template)
        self.assertIn("ng_support_url()", template)
        self.assertNotIn("trustseal.enamad.ir", template)


if __name__ == "__main__":
    unittest.main()
