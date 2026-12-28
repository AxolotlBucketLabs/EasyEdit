<?php

declare(strict_types=1);

use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\math\Facing;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld();
    $player = $server->getPlayerExact('EasyTransform');
    if ($world === null || $player === null) {
        throw new RuntimeException('Test world or player unavailable');
    }
    if ($params['action'] === 'source') {
        $world->setBlockAt(256, 90, 256, VanillaBlocks::STONE());
        $world->setBlockAt(257, 90, 256, VanillaBlocks::CHEST());
        $world->setBlockAt(258, 90, 256, VanillaBlocks::OAK_STAIRS()->setFacing(Facing::EAST));
        $chest = $world->getTileAt(257, 90, 256);
        if (!$chest instanceof Chest) {
            throw new RuntimeException('Source chest was not created');
        }
        $chest->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
        for ($x = 300; $x <= 302; ++$x) {
            $world->setBlockAt($x, 90, 300, VanillaBlocks::GOLD());
        }
        $player->teleport(new Position(256, 90, 256, $world));
    } elseif ($params['action'] === 'target') {
        $player->teleport(new Position(300, 90, 300, $world));
    } elseif ($params['action'] === 'undone') {
        for ($x = 300; $x <= 302; ++$x) {
            if ($world->getBlockAt($x, 90, 300)->getTypeId() !== VanillaBlocks::GOLD()->getTypeId()) {
                throw new RuntimeException('Undo did not restore destination');
            }
        }
    } else {
        $chest = $world->getTileAt(301, 90, 300);
        $first = $world->getBlockAt(300, 90, 300)->getTypeId();
        $last = $world->getBlockAt(302, 90, 300)->getStateId();
        $expected = VanillaBlocks::OAK_STAIRS()->setFacing(Facing::EAST)->getStateId();
        $item = $chest instanceof Chest ? $chest->getInventory()->getItem(0) : null;
        if ($first !== VanillaBlocks::GOLD()->getTypeId() || !$chest instanceof Chest
            || $item?->getTypeId() !== VanillaItems::DIAMOND()->getTypeId() || $item->getCount() !== 3 || $last !== $expected) {
            throw new RuntimeException("Unexpected transformed blocks: first=$first, chest=" . ($chest === null ? 'missing' : get_class($chest))
                . ", item=" . ($item?->getTypeId() ?? -1) . ":" . ($item?->getCount() ?? -1) . ", last=$last expected=$expected");
        }
    }
    return true;
};
