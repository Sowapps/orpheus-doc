"""Regression tests for the generated navigation and offline assets."""
from pathlib import Path
import sys
import unittest

PROJECT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(PROJECT / "scripts"))
from verify_docs import Page


class NavigationTest(unittest.TestCase):
    def setUp(self):
        self.html = (PROJECT / "html/graphs/classes.html").read_text(encoding="utf-8")

    def parse(self, html):
        page = Page()
        page.feed(html)
        page.validate_navigation()
        return page

    def test_graph(self):
        page = self.parse(self.html)
        self.assertIn("js/panzoom.js", page.scripts)
        self.assertEqual(page.graph_targets, {
            "classes/" + file.name for file in (PROJECT / "html/classes").glob("*.html")
        })

    def test_reject_broken_navigation(self):
        for before, after in [
            ('href="graphs/classes.html"', 'href="index.html"'),
            ('src="js/searchIndex.js"', 'src="js/other.js"'),
            ('src="js/fuse.js"', 'src="https://example.invalid/fuse.js"'),
            ('id="scene"', 'id="top"'),
        ]:
            with self.subTest(before=before):
                self.assertIn(before, self.html)
                with self.assertRaises(ValueError):
                    self.parse(self.html.replace(before, after))

    def test_constant_links(self):
        page = (PROJECT / "html/namespaces/default.html").read_text(encoding="utf-8")
        self.parse(page)
        for name in ("DEFAULT_LOCALE", "THEMES_PATH"):
            target = f"namespaces/default.html#constant_{name}"
            with self.subTest(name=name), self.assertRaises(ValueError):
                self.parse(page.replace(target + "--orpheus-system-constants", target, 1))


if __name__ == "__main__":
    unittest.main()
