<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\BlockOffsetVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\Sphere;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\selection\cubic\ChunkRange;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\task\editing\move\MoveTask;
use platz1de\EasyEdit\task\editing\stack\StackTask;
use platz1de\EasyEdit\utils\ShapeDimensions;
use pocketmine\utils\Limits;
use pocketmine\world\World;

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

$range = new ChunkRange(new BlockVector(-17, 0, -1), new BlockVector(16, 0, 16));
$expected = [];
for ($x = -2; $x <= 1; ++$x) {
    for ($z = -1; $z <= 1; ++$z) {
        $expected[] = World::chunkHash($x, $z);
    }
}
if (count($range) !== 12 || iterator_to_array($range, false) !== $expected) {
    throw new RuntimeException('Chunk range differs at negative coordinates');
}

$center = new OffGridBlockVector(0, 100, 0);
ShapeDimensions::checkRadius($center, 1000000);
try {
    ShapeDimensions::checkRadius($center, (float) Limits::INT32_MAX + 1);
    throw new RuntimeException('Out-of-world radius accepted');
} catch (InvalidUsageException) {
}
$sphere = new Sphere('test', $center, 1000000);
$range = $sphere->iterateNeededChunks();
if (!$range instanceof ChunkRange || count($range) < 1000000000) {
    throw new RuntimeException('Large sphere did not use a lazy chunk range');
}
$first = 0;
foreach ($range as $hash) {
    if (++$first === 3) {
        break;
    }
}
$huge = new Cube('test', new BlockVector(Limits::INT32_MIN, 0, Limits::INT32_MIN), new BlockVector(Limits::INT32_MAX, 0, Limits::INT32_MAX));
if ((new SetTask($huge, new StaticBlock(1)))->calculateEffectiveComplexity() !== PHP_INT_MAX) {
    throw new RuntimeException('Complexity should saturate on overflow');
}
if ($huge->getSize()->volume() !== PHP_INT_MAX || BlockOffsetVector::multiplySaturated(PHP_INT_MAX, 2, 0) !== 0) {
	throw new RuntimeException('Volume should saturate on overflow');
}
foreach ([
	static fn() => new MoveTask($huge, new BlockOffsetVector(1, 0, 0)),
	static fn() => new StackTask($huge, new BlockOffsetVector(1, 0, 0)),
	static fn() => new StackTask($huge, new BlockOffsetVector(0, 0, 0)),
] as $operation) {
	try {
		$operation();
		throw new RuntimeException('Invalid offset accepted');
	} catch (InvalidUsageException) {
	}
}

$undo = new StaticBlockListSelection('test', $huge->getPos1(), $huge->getPos2(), false);
if ($undo->getManager()->getChunks() !== []) {
    throw new RuntimeException('Undo allocated untouched chunks');
}
$undo->addBlock(0, 0, 0, 1);
$clone = $undo->createSafeClone();
if (count($undo->getNeededChunks()) !== 1 || count($clone->getNeededChunks()) !== 1) {
    throw new RuntimeException('Sparse undo or clone lost the changed chunk');
}
echo "Lazy chunk ranges and sparse undo passed\n";
