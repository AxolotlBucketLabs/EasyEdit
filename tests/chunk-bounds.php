<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\ChunkBounds;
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

foreach ([
    [[-1, 0, -17], [-1, 0, -17], [-16, -32, -1, -17]],
    [[16, 0, 15], [-1, 0, 16], [-16, 0, 31, 31]],
    [[0, 0, 0], [15, 0, 15], [0, 0, 15, 15]],
] as [$a, $b, $expected]) {
    [$min, $max] = ChunkBounds::cover(new BlockVector(...$a), new BlockVector(...$b));
    if ([$min->x, $min->z, $max->x, $max->z] !== $expected
        || $min->y !== World::Y_MIN || $max->y !== World::Y_MAX - 1) {
        throw new RuntimeException('Unexpected chunk bounds');
    }
}
echo "Chunk bounds passed\n";
