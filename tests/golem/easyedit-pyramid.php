<?php

declare(strict_types=1);

use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasyPyramid") ?? throw new RuntimeException("No player");
	$action = $params["action"];
	if ($action === "prepare") {
		$world->orderChunkPopulation(0, 0, null);
		return true;
	}
	$world->loadChunk(0, 0);
	if ($action === "setup") {
		for ($x = 4; $x <= 12; ++$x) {
			for ($z = 4; $z <= 12; ++$z) {
				$world->setBlockAt($x, 199, $z, VanillaBlocks::STONE(), false);
				for ($y = 200; $y <= 204; ++$y) {
					$world->setBlockAt($x, $y, $z, VanillaBlocks::AIR(), false);
				}
			}
		}
		$player->teleport(new Position(8, 200, 8, $world));
		return true;
	}
	$expected = match ($action) {
		"solid" => [BlockTypeIds::STONE, BlockTypeIds::STONE, BlockTypeIds::STONE, BlockTypeIds::AIR],
		"hollow" => [BlockTypeIds::STONE, BlockTypeIds::AIR, BlockTypeIds::STONE, BlockTypeIds::AIR],
		"undone" => [BlockTypeIds::AIR, BlockTypeIds::AIR, BlockTypeIds::AIR, BlockTypeIds::AIR],
		default => throw new RuntimeException("Unknown action")
	};
	foreach ([[5, 200, 5], [8, 201, 8], [8, 203, 8], [5, 203, 5]] as $i => [$x, $y, $z]) {
		if ($world->getBlockAt($x, $y, $z)->getTypeId() !== $expected[$i]) {
			throw new RuntimeException("Pyramid $action mismatch at $x,$y,$z");
		}
	}
	return true;
};
