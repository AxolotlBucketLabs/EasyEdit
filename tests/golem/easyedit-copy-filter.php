<?php

declare(strict_types=1);

use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld();
    $player = $server->getPlayerExact('EasyTest');
    if ($world === null || $player === null) {
        throw new RuntimeException('Test world or player is unavailable');
    }
    if ($params['action'] === 'source') {
        $world->setBlockAt(256, 90, 256, VanillaBlocks::STONE());
        $world->setBlockAt(257, 90, 256, VanillaBlocks::DIRT());
        $world->setBlockAt(300, 90, 300, VanillaBlocks::GOLD());
        $world->setBlockAt(301, 90, 300, VanillaBlocks::GOLD());
        $player->teleport(new Position(256, 90, 256, $world));
    } elseif ($params['action'] === 'target') {
        $player->teleport(new Position(300, 90, 300, $world));
    } else {
        $expected = $params['action'] === 'pasted' ? VanillaBlocks::DIRT() : VanillaBlocks::GOLD();
        if ($world->getBlockAt(300, 90, 300)->getTypeId() !== VanillaBlocks::GOLD()->getTypeId()
            || $world->getBlockAt(301, 90, 300)->getTypeId() !== $expected->getTypeId()) {
            throw new RuntimeException('Filtered paste or history produced unexpected blocks');
        }
    }
    return true;
};
