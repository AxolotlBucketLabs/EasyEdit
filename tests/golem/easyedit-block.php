<?php

declare(strict_types=1);

use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld();
	$actual = $world->getBlockAt(256, 90, 256)->getTypeId() === VanillaBlocks::STONE()->getTypeId();
	if ($actual !== $params["stone"]) {
		throw new RuntimeException("Unexpected block state after EasyEdit operation");
	}
	return true;
};
