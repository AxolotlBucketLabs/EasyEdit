<?php

declare(strict_types=1);

use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld();
	if ($world === null) {
		throw new RuntimeException("Test world unavailable");
	}
	if (($params["action"] ?? null) === "setup") {
		for ($x = 256; $x <= 257; ++$x) {
			for ($z = 256; $z <= 257; ++$z) {
				$world->setBlockAt($x, 90, $z, VanillaBlocks::AIR());
			}
		}
		return true;
	}
	$actual = $world->getBlockAt(256, 90, 256)->getTypeId() === VanillaBlocks::STONE()->getTypeId();
	if ($actual !== $params["stone"]) {
		throw new RuntimeException("Unexpected block state after EasyEdit operation");
	}
	return true;
};
