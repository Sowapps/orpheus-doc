#!/usr/bin/env php
<?php

declare(strict_types=1);

$project = dirname(__DIR__);
$workspace = realpath($argv[1] ?? dirname($project));
if ($argc > 2 || !$workspace || !is_dir($workspace)) {
    fwrite(STDERR, "Usage: php scripts/phpdoc.php [source-workspace]\n");
    exit(1);
}

$lock = fopen($project . '/cache/build.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Cannot acquire documentation build lock.\n");
    exit(1);
}
$config = simplexml_load_file($project . '/phpdoc.xml');
$types = [];
foreach ($config->xpath('//*[local-name()="source"]/*[local-name()="path"]') as $source) {
    $directory = $workspace . '/' . $source;
    if (!is_dir($directory)) {
        fwrite(STDERR, "Missing source directory: $directory\n");
        exit(1);
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
    foreach ($files as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $tokens = array_values(array_filter(
            PhpToken::tokenize(file_get_contents($file->getPathname()), TOKEN_PARSE),
            static fn(PhpToken $token): bool => !$token->isIgnorable()
        ));
        $namespace = '';
        foreach ($tokens as $index => $token) {
            $next = $tokens[$index + 1] ?? null;
            if ($token->id === T_NAMESPACE && $next !== null) {
                $namespace = $next->text === '{' ? '' : $next->text;
            }
            if (in_array($token->id, [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true) && $next?->id === T_STRING) {
                $types[] = ltrim($namespace . '\\' . $next->text, '\\');
            }
        }
    }
}

$python = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
$process = proc_open(
    [$python, __DIR__ . '/build-docs.py', PHP_BINARY, $workspace],
    [['pipe', 'r'], STDOUT, STDERR], $pipes, $project
);
if (!is_resource($process)) {
    exit(1);
}
fwrite($pipes[0], json_encode($types, JSON_THROW_ON_ERROR));
fclose($pipes[0]);
exit(proc_close($process));
