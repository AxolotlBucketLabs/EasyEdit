<?php

declare(strict_types=1);

use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\math\Facing;
use pocketmine\world\Position;
use platz1de\EasyEdit\schematic\SchematicFileAdapter;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasySchem") ?? throw new RuntimeException("No player");
	switch ($params["action"]) {
		case "prepare":
			foreach ([1, 2, 3] as $cx) {
				foreach ([1, 2, 3] as $cz) {
					$world->orderChunkPopulation($cx, $cz, null);
				}
			}
			$path = SchematicFileAdapter::resolveName("roadmap-golem", true);
			if ($path !== null && is_file($path)) {
				unlink($path);
			}
			break;
		case "source":
			$world->setBlockAt(30, 90, 30, VanillaBlocks::CHEST());
			$world->setBlockAt(31, 90, 30, VanillaBlocks::OAK_STAIRS()->setFacing(Facing::EAST));
			$world->setBlockAt(32, 90, 30, VanillaBlocks::AIR());
			$chest = $world->getTileAt(30, 90, 30);
			if (!$chest instanceof Chest) {
				throw new RuntimeException("No source chest");
			}
			$chest->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
			for ($x = 40; $x <= 42; ++$x) {
				$world->setBlockAt($x, 90, 40, VanillaBlocks::GOLD());
			}
			break;
		case "target":
			$player->teleport(new Position(40, 90, 40, $world));
			break;
		case "pasted":
			$chest = $world->getTileAt(40, 90, 40);
			if (!$chest instanceof Chest || !$chest->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND()->setCount(3))
				|| !$world->getBlockAt(41, 90, 40)->isSameState($world->getBlockAt(31, 90, 30))
				|| $world->getBlockAt(42, 90, 40)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
				throw new RuntimeException("Schematic paste lost blocks, orientation or tile data");
			}
			break;
		case "undone":
			for ($x = 40; $x <= 42; ++$x) {
				if ($world->getBlockAt($x, 90, 40)->getTypeId() !== VanillaBlocks::GOLD()->getTypeId()) {
					throw new RuntimeException("Schematic paste undo failed");
				}
			}
			break;
		default:
			throw new RuntimeException("Unknown action");
	}
	return true;
};
