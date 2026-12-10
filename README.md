# Orpheus API reference

The generated reference starts at [html/index.html](html/index.html). It covers the framework bootstrap, its file classes and the active libraries listed in [phpdoc.xml](phpdoc.xml).

## Generate the reference

Place the source repositories next to `orpheus-doc`, using the directory names in `phpdoc.xml` with their exact capitalization. The build reads the selected checkouts, including uncommitted changes. For a release, use clean checkouts of the revisions you intend to document.

Use PHP 8.4 CLI with the extensions required by phpDocumentor, Python 3 and Graphviz (`dot` on your path). The tested environment is Linux, including WSL. Graphviz renders the inheritance, interface and trait relationships from the generated type pages.

From this repository run

```sh
php scripts/phpdoc.php
```

To select a separate directory containing the source checkouts, pass its path as the sole argument. The output still belongs to this documentation repository.

```sh
php scripts/phpdoc.php /path/to/orpheus-workspace
```

The first build downloads phpDocumentor 3.10.0 from its official release and verifies its SHA-256 checksum. Subsequent builds reuse the verified PHAR in `cache/`. Composer dependencies are managed separately. The API build reads the source directories directly.

The command builds in a fresh directory, checks the public type inventory, local links, diagram, annotations and search index, and replaces `html/` after validation. A failed check exits with a nonzero status. Review the changes in `html/` together, including removed pages for types that no longer exist.

## Contributing API descriptions

The [API summary backlog](docs/api-summary-backlog.md) lists types whose search entries need a description and identifies the entry points to document first.
