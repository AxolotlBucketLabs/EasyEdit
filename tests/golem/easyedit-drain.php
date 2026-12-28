<?php

declare(strict_types=1);

use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$action = $params["action"];
	if ($action === "prepare") {
		for ($cx = 1; $cx <= 3; ++$cx) {
			for ($cz = 1; $cz <= 3; ++$cz) {
				$world->orderChunkPopulation($cx, $cz, null);
			}
		}
	} elseif ($action === "setup") {
		for ($x = 29; $x <= 35; ++$x) {
			for ($y = 89; $y <= 91; ++$y) {
				for ($z = 29; $z <= 31; ++$z) {
					$world->setBlockAt($x, $y, $z, VanillaBlocks::STONE(), false);
				}
			}
		}
		$world->setBlockAt(30, 90, 30, VanillaBlocks::WATER()->setStill(), false);
		$world->setBlockAt(32, 90, 30, VanillaBlocks::LAVA()->setStill(), false);
		$world->setBlockAt(34, 90, 30, VanillaBlocks::WATER()->setStill(), false);
	} elseif (in_array($action, ["drained", "undone", "redone"], true)) {
		$world->loadChunk(1, 1);
		$world->loadChunk(2, 1);
		$drained = $action !== "undone";
		foreach ([30 => $drained ? BlockTypeIds::AIR : BlockTypeIds::WATER,
			32 => $drained ? BlockTypeIds::AIR : BlockTypeIds::LAVA, 34 => BlockTypeIds::WATER] as $x => $type) {
			if ($world->getBlockAt($x, 90, 30)->getTypeId() !== $type) {
				throw new RuntimeException("Drain mismatch at $x during $action: " . $world->getBlockAt($x, 90, 30)->getName());
			}
		}
	} else {
		throw new RuntimeException("Unknown action");
	}
	return true;
};
