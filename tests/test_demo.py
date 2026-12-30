"""Offline package contracts. This does not execute PHP or provision a WordPress site."""
from pathlib import Path
import re
import sys
import unittest
from zipfile import ZipFile

root = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(root / "builder"))
from render import render  # noqa: E402

slug = "noghravi-child/"
images = (4, 5, 6, 7, 8, 9, 10, 11, 18, 19, 20, 21, 35)


class Demo(unittest.TestCase):
    def setUp(self):
        self.theme = ZipFile(root / "dist/noghravi-child.zip")
        self.addCleanup(self.theme.close)

    def text(self, path):
        return self.theme.read(slug + path).decode("utf-8")

    def test_theme(self):
        self.assertIsNone(self.theme.testzip())
        self.assertRegex(self.text("style.css"), r"(?m)^Template: flatsome$")
        self.assertIn("/inc/demo.php", self.text("functions.php"))
        for name in self.theme.namelist():
            self.assertTrue(name.startswith(slug))
            self.assertNotRegex(name, r"staging-only|ng-test-|noghravi-store|\.csv$|\.zip$|fixture|seed\.php")
            self.assertEqual(self.theme.read(name), (root / name).read_bytes())

    def test_only_demo_changes_rc5_to_rc6(self):
        baseline = root / "dist/rc5/noghravi-child.zip"
        demo = root / "dist/rc6/noghravi-child.zip"
        if not baseline.exists() or not demo.exists():
            self.skipTest("Historical RC5 and RC6 archives available only in the original workspace")
        with ZipFile(baseline) as old, ZipFile(demo) as rc6:
            changed = {n for n in old.namelist() if old.read(n) != rc6.read(n)}
            self.assertEqual(changed, {slug + name for name in ("style.css", "functions.php", "screenshot.png")})
            self.assertTrue(rc6.read(slug + "functions.php").decode().startswith(old.read(slug + "functions.php").decode().rstrip()))
            for added in set(rc6.namelist()) - set(old.namelist()):
                self.assertRegex(added, r"^noghravi-child/(inc/demo[-\w]*\.(txt|php)|assets/ng/\d+\.webp)$")
            for name in rc6.namelist():
                if name.startswith(slug + "inc/demo") or name == slug + "functions.php":
                    self.assertEqual(rc6.read(name), self.theme.read(name))
        self.assertEqual((baseline.parent / "noghravi-store.zip").read_bytes(),
                         (root / "dist/noghravi-store.zip").read_bytes())

    def test_ux_builder(self):
        body = self.text("inc/demo-homepage.txt")
        self.assertEqual(body, (root / "builder/homepage.txt").read_text())
        self.assertEqual(body.count("[ux_slider "), 2)
        self.assertEqual(body.count("[ux_products "), 2)
        sliders = re.findall(r"\[ux_slider [^]]+\](.*?)\[/ux_slider\]", body, re.S)
        self.assertEqual([len(re.findall(r'\[ux_banner [^]]*class="ng-hero-slide(?: |")', s))
                          for s in sliders], [3, 3])
        self.assertEqual(len(set(re.findall(r"{{ATTACHMENT_\w+}}", body))), 17)
        self.assertEqual(len(set(re.findall(r"{{TERM_\w+}}", body))), 10)
        self.assertNotIn("https://", body)

    def test_bundled_originals(self):
        originals = root.parent / "design-handoff/prototype/assets"
        for number in images:
            data = self.theme.read(f"{slug}assets/ng/{number}.webp")
            self.assertEqual(data[8:12], b"WEBP")
            if originals.is_dir():
                self.assertEqual(data, (originals / f"{number}.webp").read_bytes())

    def test_map_against_independent_renderer(self):
        body = self.text("inc/demo-homepage.txt")
        php = self.text("inc/demo-content.php")
        photo_map = dict(re.findall(r"'(ATTACHMENT_[A-Z_0-9]+)'\s*=>\s*(\d+)", php))
        category_map = dict(re.findall(r"'(TERM_[A-Z_]+)'\s*=>\s*array\(\s*'([^']+)'", php))
        self.assertEqual(set(map(int, photo_map.values())), set(images))
        self.assertEqual(set(photo_map), set(re.findall(r"{{(ATTACHMENT_\w+)}}", body)))
        self.assertEqual(set(category_map), set(re.findall(r"{{(TERM_\w+)}}", body)))
        self.assertEqual([photo_map["ATTACHMENT_HERO_" + row + "_1"] for row in ("DESKTOP", "MOBILE")],
                         ["4", "5"])
        for label in category_map.values():
            self.assertIn("'" + label + "'", self.text("inc/demo-menu.php"))
        origin = "https://store.invalid"
        for shop in ("/shop/", "/?post_type=product"):
            values = {k: 1000 + int(n) for k, n in photo_map.items()}
            values.update({k: origin + "/?product_cat=" + v for k, v in category_map.items()})
            values.update({k: origin + shop for k in re.findall(r"{{(LINK_\w+)}}", body)})
            values.update({f"GIFT_LABEL_{i}": category_map[k] for i, k in
                           enumerate(("TERM_RINGS", "TERM_NECKLACES", "TERM_BRACELETS"), 1)})
            self.assertEqual(len(values), 37)
            resolved = render(body, values, origin)
            self.assertNotIn("{{", resolved)
            self.assertEqual(len(re.findall(r'(?:bg|id)="1\d{3}"', resolved)), 17)

    def test_admin_contract(self):
        admin = self.text("inc/demo.php")
        modules = [self.text(f"inc/demo-{module}.php") for module in ("content", "media", "menu")]
        for token in ("admin_post_ng_demo_setup", "check_admin_referer(", "wp_nonce_field(",
                      "current_user_can( 'manage_options' )", "current_user_can( 'publish_pages' )",
                      "'draft'", "'page-blank.php'", "wp_safe_redirect(", "ng_demo_content()"):
            self.assertIn(token, admin)
        for token in ("function ng_demo_content(", "function ng_demo_image_id(", "function ng_demo_menu("):
            self.assertIn(token, "\n".join(modules))
        for source in [admin] + modules:
            self.assertNotRegex(source, r"admin_post_nopriv|after_switch_theme|wp_remote_|wp_delete_post|"
                                        r"wp_delete_nav_menu|wp_delete_attachment|wp_create_user|"
                                        r"staging\.noghravi|NG-TEST-|flush_rewrite_rules|wc_create_order")

    def test_action_boundaries(self):
        boot = self.text("functions.php")
        self.assertRegex(boot, r"if \( is_admin\(\) \) \{\s*require_once __DIR__ \. '/inc/demo\.php';")
        admin = self.text("inc/demo.php")
        prepare = admin.split("function ng_demo_prepare()", 1)[1].split("function ng_demo_run(", 1)[0]
        self.assertNotRegex(prepare, r"update_option|wp_update_post|set_theme_mod|wp_create_nav_menu")
        self.assertEqual(set(re.findall(r"update_option\( '([^']+)'", admin)), {"page_on_front", "show_on_front"})
        menu = self.text("inc/demo-menu.php")
        self.assertLess(menu.index("! empty( $locations['ng-categories'] )"), menu.index("wp_create_nav_menu("))
        self.assertLess(menu.index("wp_update_nav_menu_item("), menu.index("set_theme_mod("))
        self.assertIn("wp_update_nav_menu_item( $menu, 0,", menu)
        media = self.text("inc/demo-media.php")
        self.assertLess(media.index("hash_file( 'sha256', $file ) === $hash"), media.index("wp_upload_bits("))
        self.assertNotRegex(media, r"\$_(?:POST|GET|REQUEST|FILES)")


if __name__ == "__main__":
    unittest.main()
