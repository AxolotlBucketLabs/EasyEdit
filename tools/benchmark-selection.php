<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\constructor\CubicConstructor;
use pocketmine\math\Vector3;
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

$min = new BlockVector(-32, 64, -32);
$max = new BlockVector(31, 95, 31);
$chunks = [];
for ($x = -2; $x <= 1; ++$x) {
    for ($z = -2; $z <= 1; ++$z) {
        $chunks[] = World::chunkHash($x, $z);
    }
}
$run = static function (bool $current) use ($min, $max, $chunks): array {
    $count = $checksum = $tiles = 0;
    $visit = static function (int $x, int $y, int $z) use (&$count, &$checksum, &$tiles): void {
        ++$count;
        $checksum += (($x * 31 + $y) * 31 + $z);
        if (($x & 15) === 0 && ($z & 15) === 0 && ($y & 3) === 0) {
            ++$tiles;
        }
    };
    if ($current) {
        $constructor = new CubicConstructor($visit, $min, $max);
        foreach ($chunks as $chunk) {
            $constructor->moveTo($chunk);
        }
    } else {
        foreach ($chunks as $chunk) {
            World::getXZ($chunk, $cx, $cz);
            $a = Vector3::maxComponents($min->toVector(), new Vector3($cx << 4, World::Y_MIN, $cz << 4));
            $b = Vector3::minComponents($max->toVector(), new Vector3(($cx << 4) + 15, World::Y_MAX - 1, ($cz << 4) + 15));
            for ($x = $a->getX(); $x <= $b->getX(); ++$x) {
                for ($z = $a->getZ(); $z <= $b->getZ(); ++$z) {
                    for ($y = $a->getY(); $y <= $b->getY(); ++$y) {
                        $visit((int) $x, (int) $y, (int) $z);
                    }
                }
            }
        }
    }
    return [$count, $checksum, $tiles];
};
$expected = $run(false);
if ($run(true) !== $expected) {
    throw new RuntimeException('Selection traversal results differ');
}
$times = [[], []];
$peaks = [[], []];
for ($i = 0; $i < 7; ++$i) {
    foreach ($i % 2 === 0 ? [false, true] : [true, false] as $current) {
        gc_collect_cycles();
        memory_reset_peak_usage();
        $memory = memory_get_usage();
        $start = hrtime(true);
        $result = $run($current);
        $index = (int) $current;
        $times[$index][] = (hrtime(true) - $start) / 1e6;
        $peaks[$index][] = memory_get_peak_usage() - $memory;
        if ($result !== $expected) {
            throw new RuntimeException('Selection traversal changed its result');
        }
    }
}
foreach (['Historical vector getter loop', 'Current cubic constructor'] as $index => $label) {
    sort($times[$index]);
    sort($peaks[$index]);
    printf("%s: median %.2f ms, peak delta %d bytes\n", $label, $times[$index][3], $peaks[$index][3]);
}
printf("Verified %d blocks, checksum %d, %d simulated tile positions\n", ...$expected);
