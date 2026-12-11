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
require_once __DIR__ . '/phpdoc-packages.php';
try {
    $inventory = OrpheusDocs\scan($workspace);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}

$python = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
$process = proc_open(
    [$python, __DIR__ . '/build-docs.py', PHP_BINARY, $workspace],
    [['pipe', 'r'], STDOUT, STDERR], $pipes, $project
);
if (!is_resource($process)) {
    exit(1);
}
fwrite($pipes[0], json_encode($inventory, JSON_THROW_ON_ERROR));
fclose($pipes[0]);
exit(proc_close($process));
