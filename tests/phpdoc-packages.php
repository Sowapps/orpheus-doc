<?php

declare(strict_types=1);

use function OrpheusDocs\inspect;

require dirname(__DIR__) . '/scripts/phpdoc-packages.php';

function expect(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$source = <<<'PHP'
<?php
namespace Example;
use function Elsewhere\translate;
use Elsewhere\{function search, const VALUE};
/** Keep this description. */
#[Marker(['a', 'b'])]
final class Sample {
    public const ITEM = 1;
    public function test(): void {
        define('OPTION', true);
        $object = new class { public function run() {} };
        $handler = function () use ($object) {};
    }
}
interface Contract { public function run(); }
trait Shared { public function run() {} }
enum Result { case Success; }
const VALUE_A = Sample::class;
if (!function_exists('fallback')) {
    function &fallback() { static $value; return $value; }
}
PHP;
$source = str_replace("\n", "\r\n", $source);
$inventory = $errors = [];
$fixed = inspect($source, 'orpheus-example', 'sample.php', $inventory, $errors);
expect(array_column($inventory, 2) === [
    'Example\Sample', 'OPTION', 'Example\Contract', 'Example\Shared', 'Example\Result', 'VALUE_A', 'fallback',
], 'Unexpected declaration scope');
expect(count($errors) === 7 && substr_count($fixed, '@package orpheus-example') === 7, 'Missing package tags');
expect(str_contains($fixed, 'Keep this description.') && !preg_match('/(?<!\r)\n/', $fixed), 'Text or EOL changed');
PhpToken::tokenize($fixed, TOKEN_PARSE);
$after = $errors = [];
expect(inspect($fixed, 'orpheus-example', 'sample.php', $after, $errors) === $fixed, 'Second pass changed source');
expect(!$errors && $after === $inventory, 'Second pass changed declarations');

foreach (['/** @package wrong */', "/**\n * @package wrong\n * @package orpheus-example\n */"] as $comment) {
    $inventory = $errors = [];
    $fixed = inspect("<?php\n$comment\nclass Sample {}", 'orpheus-example', 'sample.php', $inventory, $errors);
    expect(count($errors) === 1 && str_contains($errors[0], 'type Sample'), 'Missing diagnostic');
    expect(substr_count($fixed, '@package') === 1 && str_contains($fixed, '@package orpheus-example'), 'Invalid fix');
}
echo "PHPDoc package checks passed.\n";
