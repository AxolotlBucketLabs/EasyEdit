<?php

declare(strict_types=1);

use platz1de\EasyEdit\brush\BrushHandler;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $player = $server->getPlayerExact('EasyExpand') ?? throw new RuntimeException('Player unavailable');
    if ($params['action'] === 'setup') {
        for ($x = 267; $x <= 275; ++$x) {
            for ($z = 267; $z <= 275; ++$z) {
                for ($y = 88; $y <= 92; ++$y) {
                    $world->setBlockAt($x, $y, $z, $y === 90 ? VanillaBlocks::STONE() : VanillaBlocks::AIR());
                }
            }
        }
        $player->teleport(new Position(271.5, 93, 271.5, $world), 0, 90);
        return true;
    }
    if ($params['action'] === 'use') {
        $tag = $player->getInventory()->getItemInHand()->getNamedTag();
        if ($tag->getString('brushType', '') !== $params['type']) {
            throw new RuntimeException('Unexpected brush type');
        }
        BrushHandler::handleBrush($tag, $player);
        return true;
    }
    $height = $params['type'] === 'expand' ? 91 : 89;
    for ($x = 267; $x <= 275; ++$x) {
        for ($z = 267; $z <= 275; ++$z) {
            $filled = $params['action'] === 'changed' && abs($x - 271) + abs($z - 271) <= 2;
            $expected = $filled ? VanillaBlocks::STONE() : VanillaBlocks::AIR();
            if ($world->getBlockAt($x, $height, $z)->getTypeId() !== $expected->getTypeId()) {
                throw new RuntimeException("Unexpected expanded block at $x, $height, $z");
            }
        }
    }
    return true;
};
