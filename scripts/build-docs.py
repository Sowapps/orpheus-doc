"""Build the API reference from the source inventory supplied by phpdoc.php."""
import hashlib
import json
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
from urllib.request import urlopen
import xml.etree.ElementTree as ET

from verify_docs import build_class_graph, verify


PROJECT = Path(__file__).resolve().parents[1]
CACHE = PROJECT / "cache"
VERSION = "3.10.0"
SHA256 = "fe1e7c23ba3329aa6f19ac3c807446159a431a195ec5d9163b0c281a15105207"
NS = "https://www.phpdoc.org"


def phpdocumentor(build):
    phar = CACHE / f"phpDocumentor-{VERSION}.phar"
    if not phar.exists():
        url = f"https://github.com/phpDocumentor/phpDocumentor/releases/download/v{VERSION}/phpDocumentor.phar"
        download = build / "download.phar"
        with urlopen(url, timeout=60) as response, download.open("wb") as stream:
            shutil.copyfileobj(response, stream)
        if hashlib.sha256(download.read_bytes()).hexdigest() != SHA256:
            raise ValueError("Invalid phpDocumentor download checksum")
        download.replace(phar)
    if hashlib.sha256(phar.read_bytes()).hexdigest() != SHA256:
        raise ValueError(f"Invalid cached phpDocumentor checksum: {phar}")
    return phar


def publish(output):
    live = PROJECT / "html"
    previous = CACHE / "previous-html"
    if previous.exists():
        raise RuntimeError(f"Previous build interrupted. Inspect {previous} before rebuilding.")
    if live.exists():
        live.rename(previous)
    try:
        output.rename(live)
    except OSError:
        if previous.exists():
            previous.rename(live)
        raise
    if previous.exists():
        shutil.rmtree(previous)


def build_docs(php, workspace, inventory):
    expected = {name for _, kind, name in inventory if kind == "type"}
    ET.register_namespace("", NS)
    with tempfile.TemporaryDirectory(prefix="build-", dir=CACHE) as temp:
        build = Path(temp)
        output = build / "html"
        config = ET.parse(PROJECT / "phpdoc.xml")
        config.find(".//{*}source").set("dsn", workspace.as_posix())
        config.find(".//{*}output").text = output.as_posix()
        config.find(".//{*}cache").text = (build / "cache").as_posix()
        config.write(build / "phpdoc.xml", encoding="utf-8", xml_declaration=True)
        subprocess.run([php, str(phpdocumentor(build)), "run", "--config", str(build / "phpdoc.xml"),
                        "--no-interaction"], cwd=workspace, check=True)
        # The default template uses the root namespace URL for the index's own heading.
        index = output / "index.html"
        html = index.read_text(encoding="utf-8")
        index.write_text(html.replace('href="namespaces/default.html#packages"',
                                      'href="index.html#packages"'), encoding="utf-8")
        build_class_graph(output, expected)
        verify(output, expected, inventory)
        publish(output)


if __name__ == "__main__":
    try:
        build_docs(sys.argv[1], Path(sys.argv[2]), json.load(sys.stdin))
    except (OSError, ValueError, RuntimeError, subprocess.CalledProcessError) as error:
        sys.exit(f"Documentation build failed: {error}")
