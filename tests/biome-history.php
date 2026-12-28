<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\selection\identifier\SelectionSerializer;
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

$selection = new StaticBlockListSelection('test', new BlockVector(-17, World::Y_MIN, -1), new BlockVector(16, World::Y_MAX - 1, 16));
$entries = [[-17, World::Y_MIN, -1, 1], [-16, 0, 0, 2], [16, World::Y_MAX - 1, 16, 255]];
foreach ($entries as [$x, $y, $z, $id]) {
    $selection->addBiome($x, $y, $z, $id);
}
$restored = SelectionSerializer::fastDeserialize(SelectionSerializer::fastSerialize($selection));
if (!$restored instanceof StaticBlockListSelection || $restored->getBiomes()?->count() !== 3) {
    throw new RuntimeException('Biome history did not round-trip');
}
$actual = [];
foreach ($restored->getNeededChunks() as $chunk) {
    foreach ($restored->getBiomes()->forChunk($chunk) as $entry) {
        $actual[] = $entry;
    }
}
foreach ($entries as $entry) {
    if (!in_array($entry, $actual, true)) {
        throw new RuntimeException('Biome history lost a position');
    }
}
echo "Biome history serialization passed\n";
