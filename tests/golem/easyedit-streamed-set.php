<?php

declare(strict_types=1);

use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	if ($params["action"] === "prepare") {
		for ($x = 16; $x <= 20; ++$x) {
			for ($z = 16; $z <= 19; ++$z) {
				$world->orderChunkPopulation($x, $z, null);
			}
		}
		return true;
	}
	for ($x = 16; $x <= 20; ++$x) {
		for ($z = 16; $z <= 19; ++$z) {
			if ($world->loadChunk($x, $z) === null) {
				throw new RuntimeException("Test chunk is unavailable");
			}
		}
	}
	$expected = $params["action"] === "stone" ? VanillaBlocks::STONE() : VanillaBlocks::AIR();
	for ($x = 256; $x <= 320; ++$x) {
		for ($z = 256; $z <= 304; ++$z) {
			for ($y = 270; $y <= 285; ++$y) {
				if (!$world->getBlockAt($x, $y, $z)->isSameState($expected)) {
					throw new RuntimeException("Unexpected block at $x,$y,$z during " . $params["action"]);
				}
			}
		}
	}
	return true;
};
