<?php

declare(strict_types=1);

use pocketmine\block\BlockTypeIds;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasyGen") ?? throw new RuntimeException("No player");
	$action = $params["action"];
	if ($action === "prepare") {
		for ($cx = 1; $cx <= 4; ++$cx) {
			for ($cz = 1; $cz <= 4; ++$cz) {
				$world->orderChunkPopulation($cx, $cz, null);
			}
		}
	} elseif ($action === "source") {
		for ($x = 34; $x <= 46; ++$x) {
			for ($z = 34; $z <= 46; ++$z) {
				$world->setBlockAt($x, 89, $z, VanillaBlocks::GRASS());
				for ($y = 90; $y <= 110; ++$y) {
					$world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
				}
			}
		}
		$player->teleport(new Position(40, 90, 40, $world));
	} elseif ($action === "tree") {
		if ($world->getBlockAt(40, 90, 40)->getTypeId() !== BlockTypeIds::OAK_LOG) {
			throw new RuntimeException("Tree trunk missing");
		}
	} elseif ($action === "tree-type") {
		$type = match ($params["type"]) {
			"birch" => BlockTypeIds::BIRCH_LOG,
			"spruce" => BlockTypeIds::SPRUCE_LOG,
			"jungle" => BlockTypeIds::JUNGLE_LOG,
			default => throw new RuntimeException("Unknown tree type")
		};
		if ($world->getBlockAt(40, 90, 40)->getTypeId() !== $type) {
			throw new RuntimeException("Expected tree trunk missing");
		}
	} elseif ($action === "tree-clear") {
		if ($world->getBlockAt(40, 90, 40)->getTypeId() !== BlockTypeIds::AIR) {
			throw new RuntimeException("Tree undo failed");
		}
	} elseif ($action === "tree-undone") {
		if ($world->getBlockAt(40, 90, 40)->getTypeId() !== BlockTypeIds::AIR) {
			throw new RuntimeException("Tree undo failed");
		}
		$world->setBlockAt(40, 99, 40, VanillaBlocks::STONE());
		$world->setBlockAt(41, 100, 40, VanillaBlocks::CHEST());
		$chest = $world->getTileAt(41, 100, 40);
		if (!$chest instanceof Chest) {
			throw new RuntimeException("Missing protected chest");
		}
		$chest->getInventory()->setItem(0, VanillaItems::DIAMOND());
		$player->teleport(new Position(40, 100, 40, $world));
	} elseif ($action === "island" || $action === "island-undone") {
		$expected = $action === "island" ? BlockTypeIds::GRASS : BlockTypeIds::AIR;
		$chest = $world->getTileAt(41, 100, 40);
		if ($world->getBlockAt(40, 100, 40)->getTypeId() !== $expected || !$chest instanceof Chest
			|| !$chest->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND())) {
			throw new RuntimeException("Island or protected tile mismatch");
		}
		if ($action === "island-undone") {
			$world->setBlockAt(40, 99, 40, VanillaBlocks::AIR());
			$player->teleport(new Position(40, 90, 40, $world));
		}
	} elseif ($action === "decoration") {
		if ($world->getBlockAt(40, 90, 40)->getTypeId() !== BlockTypeIds::STONE) {
			throw new RuntimeException("Decoration missing at target, player at " . $player->getPosition() . ", block " . $world->getBlockAt(40, 90, 40)->getName());
		}
	} elseif ($action === "decoration-undone") {
		if ($world->getBlockAt(40, 90, 40)->getTypeId() !== BlockTypeIds::AIR) {
			throw new RuntimeException("Decoration undo failed");
		}
	} else {
		throw new RuntimeException("Unknown action");
	}
	return true;
};
