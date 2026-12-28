<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\Pattern;
use platz1de\EasyEdit\pattern\PatternWrapper;
use platz1de\EasyEdit\pattern\parser\ParseError;
use platz1de\EasyEdit\pattern\parser\PatternParser;
use platz1de\EasyEdit\pattern\type\EmptyPatternData;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\world\ChunkController;
use platz1de\EasyEdit\world\ReferencedChunkManager;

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

final class WeightTestPattern extends Pattern
{
	use EmptyPatternData;
	public function __construct(private int $value) { parent::__construct([]); }
	public function getFor(int $x, int &$y, int $z, ChunkController $iterator, Selection $current): int { return $this->value; }
}

$zero = new WeightTestPattern(1);
$zero->setWeight(0);
$full = new WeightTestPattern(2);
$pattern = PatternWrapper::wrap([$zero, $full]);
$controller = new ChunkController(new ReferencedChunkManager('test'));
$pos = new BlockVector(0, 0, 0);
$selection = new Cube('test', $pos, $pos);
for ($i = 0; $i < 10000; ++$i) {
	$y = 0;
	if ($pattern->getFor(0, $y, 0, $controller, $selection) !== 2) {
		throw new RuntimeException('A zero-weight pattern was selected');
	}
}
$full->setWeight(PHP_INT_MAX);
$zero->setWeight(PHP_INT_MAX);
$pattern = PatternWrapper::wrap([$zero, $full]);
for ($i = 0; $i < 100; ++$i) {
	$y = 0;
	if (!in_array($pattern->getFor(0, $y, 0, $controller, $selection), [1, 2], true)) {
		throw new RuntimeException('Large weights were not selected');
	}
}
foreach (['1e999%stone', '-1%stone', '9223372036854775808%stone'] as $input) {
	try {
		PatternParser::parseInternal($input);
		throw new RuntimeException("Invalid weight accepted: $input");
	} catch (ParseError) {
	}
}
echo "Pattern weights passed\n";
