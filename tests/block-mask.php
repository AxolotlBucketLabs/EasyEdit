<?php

declare(strict_types=1);

use platz1de\EasyEdit\pattern\BlockMask;
use platz1de\EasyEdit\pattern\block\MaskedBlockGroup;
use platz1de\EasyEdit\pattern\block\StaticBlock;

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
foreach ([new BlockMask(new StaticBlock(42)), new BlockMask(new StaticBlock(42), true),
	new BlockMask(new MaskedBlockGroup([42 >> 4])), new BlockMask(MaskedBlockGroup::inverted([42 >> 4]))] as $mask) {
	$decoded = BlockMask::deserialize($mask->serialize());
	foreach ([0, 41, 42, 43, 80] as $state) {
		if ($mask->matches($state) !== $decoded->matches($state)) {
			throw new RuntimeException("Mask round trip failed");
		}
	}
}
if (!(new BlockMask(new StaticBlock(42), true))->matches(41)
	|| (new BlockMask(new StaticBlock(42), true))->matches(42)) {
	throw new RuntimeException("Mask inversion failed");
}
echo "Block mask tests passed" . PHP_EOL;
