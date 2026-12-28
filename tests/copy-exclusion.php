<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\task\editing\CopyTask;
use platz1de\EasyEdit\task\editing\EditTaskHandler;
use platz1de\EasyEdit\task\ExecutableTask;
use pocketmine\block\VanillaBlocks;
use pocketmine\nbt\tag\CompoundTag;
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

$handler = new class extends EditTaskHandler {
	public function __construct() {}
	public function getBlock(int $x, int $y, int $z): int {
		return ($x === 0 ? VanillaBlocks::STONE() : VanillaBlocks::DIRT())->getStateId();
	}
	public function getTile(int $x, int $y, int $z): ?CompoundTag {
		return CompoundTag::create()->setInt('x', $x)->setInt('y', $y)->setInt('z', $z);
	}
};
$selection = new Cube('test', new BlockVector(0, 64, 0), new BlockVector(1, 64, 0));
$task = new CopyTask($selection, new OffGridBlockVector(0, 64, 0), null, StaticBlock::from(VanillaBlocks::STONE()));
$restored = ExecutableTask::fastDeserialize($task->fastSerialize());
if (!$restored instanceof CopyTask) {
	throw new RuntimeException('Copy task failed to round-trip');
}
foreach ([$task, $restored] as $copy) {
	foreach ($copy->prepareConstructors($handler) as $constructor) {
		$constructor->moveTo(World::chunkHash(0, 0));
	}
	$result = (new ReflectionProperty(CopyTask::class, 'result'))->getValue($copy);
	$min = $result->getPos1();
	$max = $result->getPos2();
	$blocks = $result->getIterator();
	$excluded = $blocks->getBlock(0, $min->y, 0);
	$included = $blocks->getBlock(1, $min->y, 0);
	if ($excluded !== 0 || $included !== VanillaBlocks::DIRT()->getStateId()) {
		throw new RuntimeException("Excluded and included blocks were not copied correctly: $excluded, $included at $min->y");
	}
	$tiles = iterator_to_array($result->getTiles($min, $max));
	if (count($tiles) !== 1 || reset($tiles)->getInt('x') !== 1) {
		throw new RuntimeException('Excluded tile was copied');
	}
}
echo "Copy exclusion and task serialization passed\n";
