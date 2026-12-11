<?php

declare(strict_types=1);

// Only unpack the template from the PHAR already verified by build-docs.py.
$archive = new Phar($argv[1]);
$prefix = 'data/templates/default/';
$files = [];
foreach (new RecursiveIteratorIterator($archive) as $entry) {
    $path = substr($entry->getPathname(), strlen('phar://' . $archive->getPath() . '/'));
    if (str_starts_with($path, $prefix)) {
        $files[] = $path;
    }
}
if (!$files || !$archive->extractTo($argv[2], $files)) {
    throw new RuntimeException('Cannot extract the default phpDocumentor template');
}
