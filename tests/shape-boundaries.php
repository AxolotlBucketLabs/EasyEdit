<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\selection\constructor\CylindricalConstructor;
use platz1de\EasyEdit\selection\constructor\CubicConstructor;
use platz1de\EasyEdit\selection\constructor\HollowSphericalConstructor;
use platz1de\EasyEdit\selection\constructor\TubeConstructor;
use platz1de\EasyEdit\utils\ShapeDimensions;
use pocketmine\world\World;
use pocketmine\math\Facing;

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

$center = new OffGridBlockVector(5, World::Y_MAX - 20, 5);
$count = 0;
$visit = static function (int $x, int $y, int $z) use (&$count): void {
	if ($y < World::Y_MIN || $y >= World::Y_MAX) {
		throw new RuntimeException('Shape visited a block outside the world');
	}
	++$count;
};
$chunk = World::chunkHash(0, 0);
(new CylindricalConstructor($visit, $center, 2, 2147483647))->moveTo($chunk);
if ($count !== 260) {
	throw new RuntimeException('Tall cylinder was not clipped to world height');
}
$count = 0;
(new TubeConstructor($visit, $center, 2, 2147483647, 1))->moveTo($chunk);
if ($count !== 160) {
	throw new RuntimeException('Tall tube was not clipped to world height');
}
$count = 0;
foreach (CylindricalConstructor::hollowAround($center, 2, ShapeDimensions::normalizeThickness(1e100), 20, $visit) as $shape) {
	$shape->moveTo($chunk);
}
if ($count !== 260) {
	throw new RuntimeException('Thick cylinder should fill the shape');
}
$count = 0;
(new HollowSphericalConstructor($visit, $center, 2, 100))->moveTo($chunk);
if ($count !== 33) {
	throw new RuntimeException('Thick sphere should fill the shape');
}
$visited = [];
$visitCube = static function (int $x, int $y, int $z) use (&$visited): void {
	if ($x < 2 || $x > 4 || $y < 100 || $y > 102 || $z < 2 || $z > 4) {
		throw new RuntimeException('Thick cube escaped its bounds');
	}
	$visited["$x:$y:$z"] = true;
};
foreach (CubicConstructor::forSides(new BlockVector(2, 100, 2), new BlockVector(4, 102, 4), Facing::ALL, 4294967296, $visitCube) as $shape) {
	$shape->moveTo($chunk);
}
if (count($visited) !== 27) {
	throw new RuntimeException('Thick cube did not fill the selection');
}
try {
	ShapeDimensions::normalizeThickness(-1);
	throw new RuntimeException('Negative thickness accepted');
} catch (InvalidUsageException) {
}
echo "Shape boundaries passed\n";
