"""Adapt phpDocumentor's pinned default theme in the temporary build directory."""
import json
from pathlib import Path
import re
import shutil
import xml.etree.ElementTree as ET


HERE = Path(__file__).resolve().parent
IDE_FILE = "Orpheus/system/constants.php"
IDE_SUFFIX = "--orpheus-system-constants"
RUNTIME_FILES = {
    "DEFAULT_LOCALE": "orpheus-core/src/Core/OrpheusCoreLibrary.php",
    "THEMES_PATH": "Orpheus/system/bootstrap.php",
}


def patch(path, before, after):
    source = path.read_text(encoding="utf-8")
    if before not in source:
        raise ValueError(f"Unexpected phpDocumentor template in {path.name}: {before}")
    path.write_text(source.replace(before, after), encoding="utf-8")


def suffix(variable):
    # Use the descriptor's source path, independent of the order of the two declarations.
    return ("{% if " + variable + " is constant and " + variable + ".name in "
            + json.dumps(list(RUNTIME_FILES)) + " and " + variable + ".file.path == '"
            + IDE_FILE + "' %}" + IDE_SUFFIX + "{% endif %}")


def configure_template(theme):
    # Keep the native Reports menu and graph page. Only replace the PlantUML writer.
    manifest = ET.parse(theme / "template.xml")
    transforms = manifest.find("transformations")
    transforms.remove(transforms.find("transformation[@writer='Graph'][@artifact='graphs/classes.svg']"))
    manifest.write(theme / "template.xml", encoding="utf-8", xml_declaration=True)
    shutil.copyfile(HERE / "class-diagram.html.twig", theme / "graphs/class.html.twig")

    layout = theme / "layout.html.twig"
    text = layout.read_text(encoding="utf-8")
    text = text.replace("https://cdn.jsdelivr.net/npm/fuse.js@3.4.6", "js/fuse.js")
    text = re.sub(r'^.*<(?:link|script)\b[^>]+(?:src|href)="https://.*\n', '', text, flags=re.M)
    text = re.sub(r'<script>\s*cssVars\(\{\}\);\s*</script>', '', text)
    layout.write_text(text, encoding="utf-8")
    patch(theme / "css/variables.css.twig", "'Open Sans', Helvetica, Arial", "system-ui, Arial")
    patch(theme / "css/variables.css.twig", "'Source Code Pro'", "ui-monospace")
    components = theme / "components"
    patch(components / "header-title.html.twig", "{{ path('/') }}", "index.html")
    for template, icon, glyph, label in [
        ("header", "bars", "☰", "Menu"),
        ("headerlink", "link", "¶", "Permalink"),
        ("back-to-top", "chevron-circle-up", "↑", "Back to top"),
        ("search-results", "times", "×", "Close search"),
    ]:
        patch(components / (template + ".html.twig"), f'<i class="fas fa-{icon}"></i>',
              f'<span aria-hidden="true">{glyph}</span><span class="visually-hidden">{label}</span>')

    patch(components / "constant.html.twig", 'id="constant_{{ constant.name }}"',
          'id="constant_{{ constant.name }}' + suffix("constant") + '"')
    patch(components / "headerlink.html.twig", '}}" class="headerlink"',
          '}}' + suffix("on") + '" class="headerlink"')
    patch(components / "table-of-contents-entry.html.twig", "{{ link(node) }}",
          "{{ link(node) }}" + suffix("node"))
    for page in ("file", "namespace", "package"):
        patch(theme / (page + ".html.twig"), "{{ link(constant) }}",
              "{{ link(constant) }}" + suffix("constant"))


def finish_reference(root):
    shutil.copytree(HERE / "assets", root, dirs_exist_ok=True)
    # Inline the Graphviz drawing so the links work inside the HTML page as well as in the SVG.
    svg = (root / "graphs/classes.svg").read_text(encoding="utf-8")
    svg = svg[svg.index("<svg "):].replace('xlink:href="../classes/', 'href="classes/')
    patch(root / "graphs/classes.html", "<!-- ORPHEUS_CLASS_GRAPH -->", svg)

    # The upstream search index is keyed by qualified name and collapses the IDE declarations.
    index = root / "js/searchIndex.js"
    text = index.read_text(encoding="utf-8")
    for name, runtime in RUNTIME_FILES.items():
        target = "namespaces/default.html#constant_" + name
        pattern = r'\{[^{}]*"url":\s*"' + re.escape(target) + r'"\s*\}'
        def distinguish(match):
            entry = json.loads(match[0])
            public = dict(entry, summary=runtime)
            ide = dict(entry, summary=IDE_FILE, url=target + IDE_SUFFIX)
            return json.dumps(public) + ",\n        " + json.dumps(ide)
        text, count = re.subn(pattern, distinguish, text)
        if count != 1:
            raise ValueError(f"Unexpected number of search entries for {name}: {count}")
    index.write_text(text, encoding="utf-8")
