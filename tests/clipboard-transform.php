<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\utils\TileUtils;
use platz1de\EasyEdit\world\ChunkController;
use platz1de\EasyEdit\world\ReferencedChunkManager;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Axis;
use pocketmine\nbt\tag\CompoundTag;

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

$tile = CompoundTag::create()->setInt('x', 1)->setInt('y', -64)->setInt('z', 2)
    ->setInt(Chest::TAG_PAIRX, 2)->setInt(Chest::TAG_PAIRZ, 2);
$flipped = TileUtils::flipCompound(Axis::Y, $tile, -127);
if ($flipped->getInt('y') !== -63 || TileUtils::flipCompound(Axis::Y, $flipped, -127)->getInt('y') !== -64) {
    throw new RuntimeException('Vertical tile flip used an incorrect coordinate sum');
}
$manager = new ReferencedChunkManager('');
$min = new BlockVector(0, -64, 0);
$max = new BlockVector(1, -64, 0);
$manager->loadBetween($min, $max);
$controller = new ChunkController($manager);
$stone = VanillaBlocks::STONE()->getStateId();
$controller->setBlock(1, -64, 0, $stone);
if ($controller->collectPalette($min, $max) !== [$stone => $stone]) {
    throw new RuntimeException('Selection sentinel leaked into the block-state palette');
}
echo "Clipboard transform primitives passed\n";
