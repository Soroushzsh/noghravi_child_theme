import re
import sys
import unittest
from pathlib import Path

root = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(root / "builder"))
from render import render  # noqa: E402


class Builder(unittest.TestCase):
    def test_tokens(self):
        body = (root / "builder/homepage.txt").read_text()
        keys = set(re.findall(r"\{\{([A-Z0-9_]+)\}\}", body))
        origin = "https://local.invalid"
        values = {k: ("123" if k.startswith("ATTACHMENT_") else origin + "/shop/") for k in keys}
        result = render(body, values, origin)
        self.assertNotIn("{{", result)
        self.assertGreaterEqual(len(keys), 25)
        self.assertEqual(result.count("[ux_slider "), 2)
        self.assertIn('orderby="sales"', result)
        self.assertIn('orderby="date"', result)
        for key, bad in (("LINK_NEW", "https://external.invalid"), ("LINK_NEW", '"]'),
                         ("ATTACHMENT_CAT_SETS", "0"), ("LINK_NEW", "javascript:void(0)")):
            with self.assertRaises(ValueError):
                render(body, {**values, key: bad}, origin)
        with self.assertRaises(ValueError):
            render(body, {}, origin)

    def test_no_prototype_in_packages(self):
        for package in ["noghravi-child", "noghravi-store"]:
            for f in (root / package).rglob("*"):
                if f.suffix not in [".php", ".js", ".css"]:
                    continue
                self.assertNotRegex(f.read_text(), "کد نمونه|isDemo|catalog\\.js|prototype/assets|authPage\\(|history\\.pushState")


if __name__ == "__main__":
    unittest.main()
