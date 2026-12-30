<?php

declare(strict_types=1);

use pocketmine\block\Fence;
use pocketmine\block\FenceGate;
use pocketmine\block\VanillaBlocks;
use pocketmine\block\Wall;
use pocketmine\block\utils\WallConnectionType;
use pocketmine\math\Facing;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasyConnections") ?? throw new RuntimeException("No player");
	$action = $params["action"];
	if ($action === "source") {
		$wall = VanillaBlocks::COBBLESTONE_WALL()
			->setConnection(Facing::NORTH, WallConnectionType::SHORT)
			->setConnection(Facing::EAST, WallConnectionType::TALL)
			->setPost(true);
		$fence = VanillaBlocks::OAK_FENCE();
		$fence->setConnectedAt(Facing::NORTH, true);
		$fence->setConnectedAt(Facing::EAST, true);
		$world->setBlockAt(256, 90, 256, $wall, false);
		$world->setBlockAt(257, 90, 256, VanillaBlocks::OAK_FENCE_GATE()->setFacing(Facing::NORTH), false);
		$world->setBlockAt(258, 90, 256, $fence, false);
		$player->teleport(new Position(256, 90, 256, $world));
		return true;
	}

	$stage = $params["stage"];
	$base = 300 + 20 * $stage;
	$direction = $stage < 2 ? 1 : -1;
	if ($action === "target") {
		for ($z = $base - 2; $z <= $base + 2; ++$z) {
			$world->setBlockAt($base, 90, $z, VanillaBlocks::AIR(), false);
		}
		$player->teleport(new Position($base, 90, $base, $world));
		return true;
	}

	$wall = $world->getBlockAt($base, 90, $base);
	$gate = $world->getBlockAt($base, 90, $base + $direction);
	$fence = $world->getBlockAt($base, 90, $base + 2 * $direction);
	if (!$fence instanceof Fence || !$fence->isConnectedAt($stage === 0 ? Facing::EAST : Facing::WEST)
		|| !$fence->isConnectedAt($stage < 2 ? Facing::SOUTH : Facing::NORTH)
		|| $fence->isConnectedAt($stage === 0 ? Facing::WEST : Facing::EAST)
		|| $fence->isConnectedAt($stage < 2 ? Facing::NORTH : Facing::SOUTH)) {
		throw new RuntimeException("Fence connections changed incorrectly at stage $stage");
	}
	if (!$gate instanceof FenceGate || $gate->getFacing() !== ($stage === 0 ? Facing::EAST : Facing::WEST)) {
		throw new RuntimeException("Fence gate facing changed incorrectly at stage $stage");
	}
	if ($stage === 0 && (!$wall instanceof Wall || $wall->getConnection(Facing::EAST) !== WallConnectionType::SHORT
		|| $wall->getConnection(Facing::SOUTH) !== WallConnectionType::TALL || !$wall->isPost())) {
		throw new RuntimeException("Wall connections changed incorrectly");
	}
	return true;
};
