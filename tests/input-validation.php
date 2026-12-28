<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\CommandExecutor;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\CommandFlagParser;
use platz1de\EasyEdit\command\flags\FloatCommandFlag;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\command\flags\VectorCommandFlag;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\session\SessionIdentifier;
use platz1de\EasyEdit\utils\ArgumentParser;

$server = getenv('AXOLOTL_PM_DIR');
if ($server === false || !is_file($server . '/vendor/autoload.php')) {
    throw new RuntimeException('Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies');
}
require_once $server . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$session = new Session(new SessionIdentifier(true, 'Test'));
$command = new class implements CommandExecutor {
    public array $positional = [];
    public function process(Session $session, CommandFlagCollection $flags): void {}
    public function getKnownFlags(Session $session): array {
        return [
            'radius' => new FloatCommandFlag('radius', ['rad'], 'r'),
            'vector' => new VectorCommandFlag('vector', [], 'v')
        ];
    }
    public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator {
        $this->positional = $args;
        yield from [];
    }
};

$reject = static function (callable $call, string $label): void {
    try {
        $call();
    } catch (InvalidUsageException) {
        return;
    }
    throw new RuntimeException("Expected invalid input: $label");
};

foreach (['NaN', 'INF', '1e999', '-1e999', 'abc', '１２', ''] as $value) {
    $reject(static fn() => (new FloatCommandFlag('radius'))->parseArgument($session, $value), "float $value");
    $reject(static fn() => (new IntegerCommandFlag('size'))->parseArgument($session, $value), "integer $value");
}
foreach (['9223372036854775808', '-9223372036854775809', '2.5'] as $value) {
    $reject(static fn() => (new IntegerCommandFlag('size'))->parseArgument($session, $value), "integer $value");
}
foreach (['1,bad,3', '1,,3', '1,2', '1,2,3,4', '1e999,2,3'] as $value) {
    $reject(static fn() => (new VectorCommandFlag('vector'))->parseArgument($session, $value), "vector $value");
}
foreach (['4294967296,0,0', '0,384,0', '0,0,-4294967296'] as $value) {
    $reject(static fn() => (new VectorCommandFlag('vector'))->parseArgument($session, $value), "vector $value");
}
$reject(static fn() => ArgumentParser::parseFacing($session, 'nonsense'), 'direction');
$reject(static fn() => ArgumentParser::parseDirectionVector($session, 'north', '1e999'), 'distance');
foreach ([['--radius', '2', '--rad', '3'], ['-r', '2', '--radius', '3'], ['-rr', '2']] as $args) {
    $reject(static fn() => CommandFlagParser::parseFlags($command, $args, $session), implode(' ', $args));
}
foreach (['1000000', '1e6', '-2.5'] as $value) {
    $flag = (new FloatCommandFlag('radius'))->parseArgument($session, $value);
    if ($flag->getArgument() !== (float) $value) {
        throw new RuntimeException("Valid float changed: $value");
    }
}
foreach ([(string) PHP_INT_MAX, (string) PHP_INT_MIN, '1000000', '1e3'] as $value) {
    $flag = (new IntegerCommandFlag('size'))->parseArgument($session, $value);
    if ($flag->getArgument() !== (int) $value) {
        throw new RuntimeException("Valid integer changed: $value");
    }
}
$flags = CommandFlagParser::parseFlags($command, ['--radius', '-2', '--vector', '-1,2,-3'], $session);
if ($flags->getFloatFlag('radius') !== -2.0 || $command->positional !== []) {
    throw new RuntimeException('Flag arguments leaked into positional arguments');
}
echo "Input validation passed\n";
