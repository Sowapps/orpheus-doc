<?php

declare(strict_types=1);

namespace OrpheusDocs;

use PhpToken;
use RuntimeException;
use Throwable;

function sources(): array {
    $config = simplexml_load_file(dirname(__DIR__) . '/phpdoc.xml');
    $sources = [];
    foreach ($config->xpath('//*[local-name()="source"]/*[local-name()="path"]') as $source) {
        [$repo, $path] = explode('/', (string) $source, 2);
        $sources[$repo][] = $path;
    }
    return $sources;
}

function packageName(string $manifest): string {
    $name = json_decode($manifest, true, flags: JSON_THROW_ON_ERROR)['name'] ?? '';
    if (!is_string($name) || !preg_match('~^orpheus/(orpheus-[a-z0-9]+(?:-[a-z0-9]+)*)$~D', $name, $match)) {
        throw new RuntimeException('Expected an Orpheus package name in composer.json');
    }
    return $match[1];
}

/** Skip attributes, including nested array arguments, without losing the declaration's DocBlock. */
function skipAttribute(array $tokens, int $i): int {
    $depth = 1;
    while ($depth > 0) {
        $token = $tokens[++$i];
        if ($token->is('[')) {
            $depth++;
        } elseif ($token->is(']')) {
            $depth--;
        }
    }
    return $i;
}

/** Yield [kind, name, first token, DocBlock] for elements indexed separately by phpDocumentor. */
function declarations(string $source): \Generator {
    $tokens = array_values(array_filter(PhpToken::tokenize($source, TOKEN_PARSE),
        static fn(PhpToken $t) => !$t->is([T_WHITESPACE, T_COMMENT])));
    $namespace = '';
    $scope = ['global'];
    $pending = $doc = $start = null;
    foreach ($tokens as $i => $token) {
        if ($i <= ($skip ?? -1)) {
            continue;
        }
        if ($token->is(T_DOC_COMMENT)) {
            $doc = $token;
            continue;
        }
        if ($token->is([T_ATTRIBUTE, T_ABSTRACT, T_FINAL, T_READONLY])) {
            $start ??= $token;
            if ($token->is(T_ATTRIBUTE)) {
                $skip = skipAttribute($tokens, $i);
            }
            continue;
        }
        $next = $tokens[$i + 1] ?? null;
        $kind = $name = null;
        if ($token->is(T_NAMESPACE)) {
            $namespace = $next->is('{') ? '' : $next->text;
            $pending = 'namespace';
        } elseif ($token->is(T_USE) && !$next->is('(') && end($scope) !== 'type') {
            // Includes grouped imports and "use function" / "use const".
            $skip = $i;
            while (!$tokens[$skip]->is(';')) {
                $skip++;
            }
        } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM]) && !$tokens[$i - 1]->is(T_DOUBLE_COLON)) {
            $pending = 'type';
            if ($next->is(T_STRING)) {
                $kind = 'type';
                $name = $next->text;
            }
        } elseif ($token->is(T_FUNCTION)) {
            $pending = 'function';
            if ($next->text === '&') {
                $next = $tokens[$i + 2];
            }
            if (end($scope) !== 'type' && $next->is(T_STRING)) {
                $kind = 'function';
                $name = $next->text;
            }
        } elseif ($token->is(T_CONST) && end($scope) !== 'type') {
            $kind = 'constant';
            $name = $next->text;
        } elseif ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED])
            && strtolower(ltrim($token->text, '\\')) === 'define' && $next?->is('(')
            && !$tokens[$i - 1]->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION])
            && $tokens[$i + 2]->is(T_CONSTANT_ENCAPSED_STRING) && $tokens[$i + 3]->is(',')) {
            $kind = 'constant';
            $name = substr($tokens[$i + 2]->text, 1, -1);
        } elseif ($token->is(['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
            $scope[] = $pending ?? 'block';
            $pending = null;
        } elseif ($token->is('}')) {
            if (array_pop($scope) === 'namespace') {
                $namespace = '';
            }
        } elseif ($token->is(';')) {
            $pending = null;
        }
        if ($kind !== null) {
            $qualified = $kind === 'type' && $namespace !== '' ? "$namespace\\$name" : $name;
            yield [$kind, $qualified, $start ?? $token, $doc];
        }
        $doc = $start = null;
    }
}

/** Return the original comment unchanged if its single package tag is already correct. */
function annotate(string $comment, string $package, string $indent, string $eol): string {
    $tag = "@package $package";
    if ($comment === '') {
        return "/** $tag */" . $eol . $indent;
    }
    $body = substr($comment, 3, -2);
    $pattern = '/^([ \t]*\*?[ \t]*)@package\b[^\r\n]*/m';
    $seen = false;
    $fixed = preg_replace_callback($pattern, static function ($match) use (&$seen, $tag) {
        if ($seen) {
            return rtrim($match[1]);
        }
        $seen = true;
        return trim(substr($match[0], strlen($match[1]))) === $tag
            ? $match[0] : $match[1] . $tag . (str_ends_with($match[0], ' ') ? ' ' : '');
    }, $body);
    if (!$seen) {
        $fixed = rtrim($body) . $eol . $indent . " * $tag" . $eol . $indent . ' ';
    }
    return '/**' . $fixed . '*/';
}

function inspect(string $source, string $package, string $file, array &$inventory, array &$errors): string {
    $edits = [];
    $eol = str_contains($source, "\r\n") ? "\r\n" : "\n";
    foreach (declarations($source) as [$kind, $name, $token, $doc]) {
        $inventory[] = [$package, $kind, $name];
        $pos = ($doc ?? $token)->pos;
        $line = strrpos(substr($source, 0, $pos), "\n");
        $indent = substr($source, $line === false ? 0 : $line + 1, $pos - ($line === false ? 0 : $line + 1));
        $comment = $doc?->text ?? '';
        $replacement = annotate($comment, $package, trim($indent) === '' ? $indent : '', $eol);
        if ($comment !== $replacement) {
            $errors[] = "$file:$token->line $kind $name expects exactly one @package $package";
            $edits[] = [$pos, strlen($comment), $replacement];
        }
    }
    foreach (array_reverse($edits) as [$pos, $length, $replacement]) {
        $source = substr_replace($source, $replacement, $pos, $length);
    }
    return $source;
}

function git(string $dir, array $args, string $input = ''): string {
    $process = proc_open(['git', ...$args], [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes, $dir);
    if (!is_resource($process)) {
        throw new RuntimeException("Cannot run Git in $dir");
    }
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $data = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException("Git failed in $dir");
    }
    return $data;
}

/** Read blobs by index object ID. Never read partially staged files from disk. */
function stagedFiles(string $dir, array $paths): array {
    $entries = git($dir, ['ls-files', '--stage', '-z', '--', 'composer.json', ...$paths]);
    $ids = [];
    foreach (explode("\0", rtrim($entries, "\0")) as $entry) {
        if ($entry === '') {
            continue;
        }
        [$meta, $file] = explode("\t", $entry, 2);
        [$mode, $id, $stage] = explode(' ', $meta);
        if ($file === 'composer.json' || str_ends_with($file, '.php')) {
            if ($stage !== '0' || !str_starts_with($mode, '100')) {
                throw new RuntimeException("Expected a regular staged file: $file");
            }
            $ids[$file] = $id;
        }
    }
    $files = [];
    foreach (array_chunk($ids, 32, true) as $batch) {
        $data = git($dir, ['cat-file', '--batch'], implode("\n", $batch) . "\n");
        $pos = 0;
        foreach ($batch as $file => $id) {
            $end = strpos($data, "\n", $pos);
            if ($end === false || !preg_match("/^$id blob ([0-9]+)$/D", substr($data, $pos, $end - $pos), $match)) {
                throw new RuntimeException("Cannot read staged blob: $file");
            }
            $size = (int) $match[1];
            $files[$file] = substr($data, $end + 1, $size);
            $pos = $end + 2 + $size;
        }
    }
    return $files;
}

function workingFiles(string $dir, array $paths): array {
    $files = ['composer.json' => file_get_contents("$dir/composer.json")];
    foreach ($paths as $path) {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$dir/$path"));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                if ($file->isLink()) {
                    throw new RuntimeException("Unexpected source symlink: $file");
                }
                $files[substr($file->getPathname(), strlen($dir) + 1)] = file_get_contents($file->getPathname());
            }
        }
    }
    return $files;
}

function scan(string $workspace, bool $fix = false, bool $cached = false, ?string $only = null): array {
    $inventory = $errors = $changes = $packages = [];
    $sources = sources();
    if ($only !== null && !isset($sources[$only])) {
        throw new RuntimeException("Unknown source repository: $only");
    }
    foreach ($sources as $repo => $paths) {
        if ($only !== null && $repo !== $only) {
            continue;
        }
        $dir = "$workspace/$repo";
        try {
            $files = $cached ? stagedFiles($dir, $paths) : workingFiles($dir, $paths);
            $package = packageName($files['composer.json'] ?? '{}');
            if (isset($packages[$package])) {
                throw new RuntimeException("Duplicate package $package in $repo and $packages[$package]");
            }
            $packages[$package] = $repo;
            unset($files['composer.json']);
            foreach ($files as $file => $source) {
                $updated = inspect($source, $package, "$repo/$file", $inventory, $errors);
                if ($source !== $updated) {
                    $changes["$dir/$file"] = $updated;
                }
            }
        } catch (Throwable $e) {
            throw new RuntimeException("$repo: " . $e->getMessage(), previous: $e);
        }
    }
    if ($errors && !$fix) {
        throw new RuntimeException(implode("\n", $errors));
    }
    foreach ($changes as $path => $updated) {
        if (file_put_contents($path, $updated) !== strlen($updated)) {
            throw new RuntimeException("Could not update $path");
        }
    }
    if ($fix) {
        echo count($errors) . ' annotations updated in ' . count($changes) . " files.\n";
    }
    return $inventory;
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        $options = array_slice($argv, 1);
        $repo = null;
        if (($options[0] ?? '') === '--repo') {
            array_shift($options);
            $repo = array_shift($options) ?? '';
        }
        if (!in_array($options, [['--fix'], ['--check'], ['--check', '--cached']], true)) {
            throw new RuntimeException('Usage: php phpdoc-packages.php [--repo NAME] (--fix | --check [--cached])');
        }
        $inventory = scan(dirname(__DIR__, 2), $options === ['--fix'], isset($options[1]), $repo);
        echo count($inventory) . " PHPDoc declarations checked.\n";
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }
}
