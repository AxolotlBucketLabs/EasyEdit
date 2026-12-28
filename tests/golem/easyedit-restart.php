<?php

declare(strict_types=1);

use platz1de\EasyEdit\session\SessionManager;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$action = $params["action"];
	if ($action === "prepare") {
		$world->orderChunkPopulation(2, 2, null);
	} elseif ($action === "setup") {
		$world->setBlockAt(40, 199, 40, VanillaBlocks::STONE());
		$world->setBlockAt(40, 200, 40, VanillaBlocks::AIR());
		$world->setBlockAt(41, 200, 40, VanillaBlocks::AIR());
		$player = $agent->getServer()->getPlayerExact("EasyRestart") ?? throw new RuntimeException("No player");
		$player->teleport(new Position(40, 200, 40, $world));
	} elseif ($action === "before-stop") {
		$world->loadChunk(2, 2);
		if (!$world->getBlockAt(40, 200, 40)->isSameState(VanillaBlocks::STONE()) || !SessionManager::get("EasyRestart")->canUndo()) {
			throw new RuntimeException("Edit or history missing before restart: " . $world->getBlockAt(40, 200, 40)->getName());
		}
	} elseif ($action === "uninstalled" || $action === "reinstalled") {
		$world->loadChunk(2, 2);
		if (!$world->getBlockAt(40, 200, 40)->isSameState(VanillaBlocks::STONE())) {
			throw new RuntimeException("Saved world changed across restart");
		}
		if ($action === "uninstalled" && class_exists(SessionManager::class)) {
			throw new RuntimeException("EasyEdit is still loaded");
		}
		if ($action === "reinstalled" && SessionManager::get("EasyRestart")->canUndo()) {
			throw new RuntimeException("Old session history survived restart");
		}
	} else {
		throw new RuntimeException("Unknown action");
	}
	return true;
};
