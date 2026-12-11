"""Validate generated pages, search destinations and the class diagram before publication."""
from collections import Counter
from html.parser import HTMLParser
import json
import re
import subprocess
from urllib.parse import unquote, urljoin, urlsplit
import xml.etree.ElementTree as ET


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.anchors = set()
        self.links = set()
        self.base = ""

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if attrs.get("id"):
            self.anchors.add(attrs["id"])
        if tag == "a" and attrs.get("name"):
            self.anchors.add(attrs["name"])
        if tag == "base":
            self.base = attrs.get("href", "")
        elif tag in ("a", "link", "img", "script", "iframe", "object"):
            key = {"a": "href", "link": "href", "object": "data"}.get(tag, "src")
            if attrs.get(key):
                self.links.add(attrs[key])


class Relationships(HTMLParser):
    """Read the extends, implements and uses spans in phpDocumentor type headings."""
    def __init__(self):
        super().__init__()
        self.relationship = None
        self.parents = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "span" and attrs.get("class") in ("phpdocumentor-element__extends",
                                                    "phpdocumentor-element__implements"):
            self.relationship = ""
        if tag == "abbr" and self.relationship and attrs.get("title"):
            self.parents.append((self.relationship, attrs["title"].lstrip("\\")))

    def handle_data(self, data):
        if self.relationship == "" and data.strip() in ("extends", "implements", "uses"):
            self.relationship = data.strip()

    def handle_endtag(self, tag):
        if tag == "span":
            self.relationship = None


def build_class_graph(root, expected):
    quote = json.dumps
    dot = ["digraph classes {", "rankdir=LR;", 'node [shape=box,fontname="Helvetica"];']
    for name in sorted(expected):
        path = "classes/" + name.replace("\\", "-") + ".html"
        dot.append(f'{quote(name)} [URL={quote("../" + path)}];')
        relations = Relationships()
        relations.feed((root / path).read_text(encoding="utf-8"))
        for relation, parent in relations.parents:
            dot.append(f"{quote(name)} -> {quote(parent)} [label={quote(relation)}];")
    dot.append("}")
    subprocess.run(["dot", "-Tsvg", "-o", str(root / "graphs/classes.svg")],
                   input="\n".join(dot), encoding="utf-8", check=True)


def verify_packages(root, inventory):
    # Keep duplicate global names. Two source files can declare the same constant.
    expected = Counter((package, kind, name.replace("\\", "-") if kind == "type" else name)
                       for package, kind, name in inventory)
    actual = Counter()
    for path in (root / "packages").glob("*.html"):
        html = path.read_text(encoding="utf-8")
        for name in re.findall(r'__entry -(?:class|interface|trait|enum)"><a href="classes/([^"]+)\.html"', html):
            actual[path.stem, "type", name] += 1
        for kind, name in re.findall(r'<h4 [^>]+id="(function|constant)_([^"]+)"', html):
            actual[path.stem, kind, name] += 1
    if expected != actual:
        raise ValueError(f"Package inventory differs. Missing {expected - actual}, unexpected {actual - expected}")
    print(f"Verified {len(inventory)} declarations in {len({item[0] for item in inventory})} packages.")


def verify(root, expected, inventory):
    verify_packages(root, inventory)
    files = {path.relative_to(root).as_posix() for path in root.rglob("*") if path.is_file()}
    required = {"index.html", "indices/files.html", "reports/errors.html", "graphs/classes.svg"}
    if not required <= files:
        raise ValueError(f"Missing generated files: {sorted(required - files)}")
    classes = {"classes/" + name.replace("\\", "-") + ".html" for name in expected}
    actual = {f for f in files if f.startswith("classes/") and f.endswith(".html")}
    if not classes or actual != classes:
        raise ValueError(f"Class inventory differs: {sorted(actual ^ classes)}")

    graph = ET.parse(root / "graphs/classes.svg")
    groups = graph.findall(".//{http://www.w3.org/2000/svg}g")
    diagram_links = {a.get("{http://www.w3.org/1999/xlink}href")
                     for a in graph.findall(".//{http://www.w3.org/2000/svg}a")}
    if diagram_links != {"../" + path for path in classes} or not any(g.get("class") == "edge" for g in groups):
        raise ValueError("Class diagram is missing types or relationships")
    report = (root / "reports/errors.html").read_text(encoding="utf-8")
    if re.search(r"<td[^>]*>\s*(ERROR|WARNING|CRITICAL)\s*</td>", report, re.I):
        raise ValueError("phpDocumentor reported invalid annotations in reports/errors.html")

    pages = {}
    for path in sorted(f for f in files if f.endswith(".html")):
        page = Page()
        page.feed((root / path).read_text(encoding="utf-8"))
        pages[path] = page

    origin = "https://documentation.invalid/"
    def check(url, source):
        target = urlsplit(url)
        if target.netloc != "documentation.invalid":
            return
        path = unquote(target.path).lstrip("/")
        if not path or path.endswith("/"):
            path += "index.html"
        if path not in files:
            raise ValueError(f"{source}: missing target {path}")
        if target.fragment and path in pages and unquote(target.fragment) not in pages[path].anchors:
            raise ValueError(f"{source}: missing anchor {path}#{target.fragment}")

    for path, page in pages.items():
        base = urljoin(origin + path, page.base)
        for link in page.links:
            check(urljoin(base, link), path)

    raw = (root / "js/searchIndex.js").read_text(encoding="utf-8")
    entries = json.loads(raw[raw.index("["):raw.rindex("]") + 1])
    indexed = {entry["fqsen"].lstrip("\\") for entry in entries}
    if not expected <= indexed:
        raise ValueError(f"Types missing from search: {sorted(expected - indexed)}")
    for entry in entries:
        check(urljoin(origin, entry["url"]), "search index")
    print(f"Verified {len(classes)} types, {len(pages)} HTML pages and {len(entries)} search entries.")
