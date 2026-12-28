<?php

declare(strict_types=1);

use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasyPoly") ?? throw new RuntimeException("No player");
	$action = $params["action"];
	if ($action === "prepare") {
		foreach ([-2, -1, 1, 2] as $cx) {
			foreach ([-2, -1, 1, 2] as $cz) {
				if (($cx < 0) === ($cz < 0)) {
					$world->orderChunkPopulation($cx, $cz, null);
				}
			}
		}
	} elseif ($action === "setup") {
		foreach ([-2, -1, 1, 2] as $cx) {
			foreach ([-2, -1, 1, 2] as $cz) {
				if (($cx < 0) === ($cz < 0) && $world->loadChunk($cx, $cz) === null) {
					throw new RuntimeException("Test chunk not generated");
				}
			}
		}
		for ($x = -18; $x <= -12; ++$x) {
			for ($z = -18; $z <= -12; ++$z) {
				for ($y = 90; $y <= 92; ++$y) {
					$world->setBlockAt($x, $y, $z, VanillaBlocks::STONE());
					$world->setBlockAt($x + 48, $y, $z + 48, VanillaBlocks::GOLD());
				}
			}
		}
		$world->setBlockAt(-17, 91, -17, VanillaBlocks::GOLD());
		$player->teleport(new Position(-18, 90, -18, $world));
	} elseif ($action === "edited" || $action === "pasted" || $action === "undone") {
		$checks = $action === "edited"
			? [[-18, 90, -15, "dirt"], [-14, 91, -14, "stone"], [-17, 91, -17, "gold"], [-12, 92, -17, "dirt"]]
			: [[30, 90, 33, $action === "pasted" ? "dirt" : "gold"], [34, 91, 34, "gold"], [31, 91, 31, "gold"]];
		foreach ($checks as [$x, $y, $z, $name]) {
			$expected = match ($name) {
				"dirt" => VanillaBlocks::DIRT(),
				"stone" => VanillaBlocks::STONE(),
				"gold" => VanillaBlocks::GOLD(),
			};
			if ($world->getBlockAt($x, $y, $z)->getStateId() !== $expected->getStateId()) {
				throw new RuntimeException("Unexpected block at $x $y $z during $action");
			}
		}
	} elseif ($action === "target") {
		$player->teleport(new Position(30, 90, 30, $world));
	} else {
		throw new RuntimeException("Unknown action");
	}
	return true;
};
