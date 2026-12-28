<?php

declare(strict_types=1);

use platz1de\EasyEdit\brush\BrushHandler;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $player = $server->getPlayerExact('EasySmooth') ?? throw new RuntimeException('Player unavailable');
    $bottom = $params['face'] === 'bottom';
    $tip = $bottom ? 88 : 92;
    foreach ([16, 17] as $cx) {
        foreach ([16, 17] as $cz) {
            if ($world->loadChunk($cx, $cz) === null) {
                throw new RuntimeException('Test chunk unavailable');
            }
        }
    }
    switch ($params['action']) {
        case 'setup':
            for ($x = 264; $x <= 278; ++$x) {
                for ($z = 264; $z <= 278; ++$z) {
                    for ($y = 85; $y <= 97; ++$y) {
                        $solid = $bottom ? ($y >= 90 && $y <= 92) : ($y >= 88 && $y <= 90);
                        if ($x === 271 && $z === 271 && ($bottom ? ($y === 88 || $y === 89) : ($y === 91 || $y === 92))) {
                            $solid = true;
                        }
                        $world->setBlockAt($x, $y, $z, $solid ? VanillaBlocks::STONE() : VanillaBlocks::AIR());
                    }
                }
            }
            $world->setBlockAt(274, 90, 271, VanillaBlocks::CHEST());
            $chest = $world->getTileAt(274, 90, 271);
            if (!$chest instanceof Chest) {
                throw new RuntimeException('Test chest unavailable');
            }
            $chest->getInventory()->setItem(0, VanillaItems::DIAMOND());
            $player->teleport(new Position(271.5, 96, 271.5, $world), 0, 90);
            break;
        case 'use':
            $tag = $player->getInventory()->getItemInHand()->getNamedTag();
            if ($tag->getString('brushType', '') !== 'smooth-' . $params['face']) {
                throw new RuntimeException('Unexpected brush type');
            }
            BrushHandler::handleBrush($tag, $player);
            break;
        case 'changed':
        case 'redone':
        case 'undone':
            $expected = $params['action'] === 'undone' ? VanillaBlocks::STONE() : VanillaBlocks::AIR();
            if ($world->getBlockAt(271, $tip, 271)->getTypeId() !== $expected->getTypeId()) {
                throw new RuntimeException('Surface was not smoothed or restored');
            }
            $chest = $world->getTileAt(274, 90, 271);
            if (!$chest instanceof Chest || !$chest->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND())) {
                throw new RuntimeException('Protected tile was changed');
            }
            break;
        default:
            throw new RuntimeException('Unknown smoothing action');
    }
    return true;
};
