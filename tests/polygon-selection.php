<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockOffsetVector;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\identifier\SelectionSerializer;
use platz1de\EasyEdit\selection\PolygonGeometry;
use platz1de\EasyEdit\selection\PolygonSelection;
use platz1de\EasyEdit\selection\SelectionContext;
use pocketmine\world\World;

$server = getenv("AXOLOTL_PM_DIR");
if ($server === false || !is_file($server . "/vendor/autoload.php")) {
	throw new RuntimeException("Set AXOLOTL_PM_DIR to an Axolotl-PM checkout");
}
require_once $server . "/vendor/autoload.php";
spl_autoload_register(static function (string $class): void {
	$file = dirname(__DIR__) . "/src/" . str_replace("\\", "/", $class) . ".php";
	if (is_file($file)) {
		require_once $file;
	}
});
$check = static function (bool $condition, string $message): void {
	if (!$condition) {
		throw new RuntimeException($message);
	}
};
$points = [[-18, -18], [-12, -18], [-12, -16], [-16, -16], [-16, -12], [-18, -12]];
$check(PolygonGeometry::isValid($points), "Concave polygon rejected");
$check(PolygonGeometry::isValid(array_reverse($points)), "Reversed polygon rejected");
$check(PolygonGeometry::contains($points, -18, -15), "Boundary missing");
$check(PolygonGeometry::contains($points, -17, -15), "Interior missing");
$check(!PolygonGeometry::contains($points, -14, -14), "Concave cutout included");
$check(!PolygonGeometry::isValid([[0, 0], [3, 3], [0, 3], [3, 0]]), "Crossing accepted");
$check(!PolygonGeometry::isValid([[0, 0], [1, 0], [2, 0]]), "Collinear vertices accepted");
$check(!PolygonGeometry::isValid([[0, 0], [400, 0], [400, 400]]), "Oversized polygon accepted");

$selection = new PolygonSelection("test", null, null);
foreach ($points as $i => [$x, $z]) {
	$selection->setPos(new BlockVector($x, $i === 0 ? 2 : 5, $z), $i === 0 ? 1 : 2);
}
$decoded = SelectionSerializer::fastDeserialize(SelectionSerializer::fastSerialize($selection));
$check($decoded instanceof PolygonSelection && $decoded->getColumns() === $points, "Polygon round trip failed");
foreach ([SelectionContext::full(), SelectionContext::hollow(), SelectionContext::walls()] as $context) {
	$seen = [];
	$constructors = iterator_to_array($decoded->asShapeConstructors(static function (int $x, int $y, int $z) use (&$seen): void {
		$key = "$x:$y:$z";
		if (isset($seen[$key])) {
			throw new RuntimeException("Duplicate coordinate");
		}
		$seen[$key] = true;
	}, $context));
	$count = 0;
	foreach ($constructors as $constructor) {
		$count += $constructor->getBlockCount();
		$shifted = $constructor->offset(new BlockOffsetVector(32, 1, 32));
		foreach ([$constructor, $shifted] as $shape) {
			for ($cx = -2; $cx <= 1; ++$cx) {
				for ($cz = -2; $cz <= 1; ++$cz) {
					$chunk = World::chunkHash($cx, $cz);
					if ($shape->needsChunk($chunk)) {
						$shape->moveTo($chunk);
					}
				}
			}
		}
	}
	$check(count($seen) === $count * 2, "Traversal count mismatch");
	$check(!isset($seen["-14:3:-14"]), "Traversal escaped polygon");
}
echo "Polygon selection tests passed" . PHP_EOL;
