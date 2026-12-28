<?php

declare(strict_types=1);

use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasySeed") ?? throw new RuntimeException("No player");
	$action = $params["action"];
	if ($action === "prepare") {
		foreach ([-2, -1] as $cx) {
			foreach ([-2, -1] as $cz) {
				$world->orderChunkPopulation($cx, $cz, null);
			}
		}
		return true;
	}
	if ($action === "setup") {
		for ($x = -21; $x <= -11; ++$x) {
			for ($z = -21; $z <= -11; ++$z) {
				for ($y = 196; $y <= 200; ++$y) {
					$world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
				}
			}
		}
		$world->setBlockAt(-16, 199, -16, VanillaBlocks::STONE());
		$player->teleport(new Position(-16, 200, -16, $world));
		return true;
	}
	$states = [];
	for ($x = -21; $x <= -11; ++$x) {
		for ($z = -21; $z <= -11; ++$z) {
			for ($y = 196; $y <= 200; ++$y) {
				$states[] = $world->getBlockAt($x, $y, $z)->getStateId();
			}
		}
	}
	$hash = hash("sha256", serialize($states));
	if ($action === "original") {
		if ($world->getBlockAt(-16, 200, -16)->getTypeId() !== BlockTypeIds::AIR) {
			throw new RuntimeException("Island center was not clear");
		}
		$GLOBALS["easyedit_island_original"] = $hash;
	} elseif ($action === "first") {
		if ($hash === ($GLOBALS["easyedit_island_original"] ?? null) || $world->getBlockAt(-16, 200, -16)->getTypeId() !== BlockTypeIds::GRASS) {
			throw new RuntimeException("Island not generated");
		}
		$GLOBALS["easyedit_island_first"] = $hash;
	} elseif ($action === "undone" || $action === "repeat") {
		$key = $action === "undone" ? "easyedit_island_original" : "easyedit_island_first";
		if ($hash !== ($GLOBALS[$key] ?? null)) {
			throw new RuntimeException("Island $action did not match");
		}
	} else {
		throw new RuntimeException("Unknown action");
	}
	return true;
};
