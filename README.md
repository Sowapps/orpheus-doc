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

The command checks source package annotations, builds in a fresh directory and verifies package membership, public types, local links, the diagram, annotations and the search index before replacing `html/`. A failed check exits with a nonzero status. Review the changes in `html/` together, including removed pages for types that no longer exist.

## PHPDoc packages

Each class, interface, trait, enum, named function outside a type and global constant has one
`@package` tag in its own DocBlock. This includes conditional declarations and constants
created with a literal name in `define()`. Methods, properties, class constants and anonymous
functions do not need a tag. Use the part of the repository's Composer name after the slash.
For example, `orpheus/orpheus-framework` gives `@package orpheus-framework`.
phpDocumentor uses hyphens to build the package hierarchy.

Run these commands from `orpheus-doc` with PHP 8.4 CLI, SimpleXML and the tokenizer.
The source paths come from [phpdoc.xml](phpdoc.xml). The cached check also needs Git.

```sh
php scripts/phpdoc-packages.php --check
php scripts/phpdoc-packages.php --fix
php scripts/phpdoc-packages.php --check --cached
```

`--fix` edits working files only. Review and stage the changes yourself. Both checks are
read-only. The cached check reads each repository's entire indexed source scope and indexed
`composer.json`, including when only the package name changes. To select a single checkout,
put `--repo` and its directory name before the mode, for example
`php scripts/phpdoc-packages.php --repo Orpheus --check --cached`.

### Pre-commit check

The shared Orpheus workspace hook already runs this check for each documented repository.
Check the active path with `git config --get core.hooksPath` and test it from a source
repository with `git hook run pre-commit`. The workspace hook is local to that installation.

For a separate clone with the same sibling directory layout, add the following command to
the source repository's active `pre-commit` shell hook before its final exit. Preserve any
existing checks. If no hook exists, create `.git/hooks/pre-commit` with a `#!/bin/sh` first
line and make it executable. Replace `orpheus-core` with the checkout name in `phpdoc.xml`.

```sh
php ../orpheus-doc/scripts/phpdoc-packages.php --repo orpheus-core --check --cached || exit 1
```

Git does not distribute local hooks with a clone. The documentation build checks the
selected source files independently of hook activation.

## Contributing API descriptions

The [API summary backlog](docs/api-summary-backlog.md) lists types whose search entries need a description and identifies the entry points to document first.
