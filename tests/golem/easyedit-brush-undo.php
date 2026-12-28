<?php

declare(strict_types=1);

use platz1de\EasyEdit\brush\BrushHandler;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\tag\CompoundTag as NbtCompoundTag;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld();
    $player = $server->getPlayerExact('EasyBrush');
    if ($world === null || $player === null) {
        throw new RuntimeException('Test world or player unavailable');
    }
    $snapshot = static function () use ($world): array {
        $states = [];
        for ($x = 268; $x <= 275; ++$x) {
            for ($z = 268; $z <= 275; ++$z) {
                for ($y = 87; $y <= 93; ++$y) {
                    $states[] = $world->getBlockAt($x, $y, $z)->getStateId();
                }
            }
        }
        return $states;
    };
    $checkChest = static function () use ($world): void {
        $chest = $world->getTileAt(272, 90, 271);
        if (!$chest instanceof Chest || !$chest->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND()->setCount(3))) {
            throw new RuntimeException('Chest inventory was not preserved');
        }
    };
    switch ($params['action']) {
        case 'setup':
            for ($x = 268; $x <= 275; ++$x) {
                for ($z = 268; $z <= 275; ++$z) {
                    for ($y = 87; $y <= 93; ++$y) {
                        $world->setBlockAt($x, $y, $z, $y <= 90 ? VanillaBlocks::STONE() : VanillaBlocks::AIR());
                    }
                }
            }
            $world->setBlockAt(272, 90, 271, VanillaBlocks::CHEST());
            $chest = $world->getTileAt(272, 90, 271);
            if (!$chest instanceof Chest) {
                throw new RuntimeException('Test chest unavailable');
            }
            $chest->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
            $GLOBALS['easyedit_brush_before'] = $snapshot();
            $player->teleport(new Position(271.5, 93, 271.5, $world), 0, 90);
            $target = $player->getTargetBlock(10);
            if ($target === null || $target->getPosition()->getFloorY() !== 90) {
                throw new RuntimeException('Could not target test surface');
            }
            BrushHandler::handleBrush(NbtCompoundTag::create()->setString('brushType', 'sphere')
                ->setFloat('brushSize', 2)->setString('brushPattern', 'dirt'), $player);
            break;
        case 'changed':
        case 'redone':
            if ($world->getBlockAt(271, 90, 271)->getTypeId() !== VanillaBlocks::DIRT()->getTypeId()
                || $snapshot() === $GLOBALS['easyedit_brush_before']) {
                throw new RuntimeException('Brush did not change the test surface');
            }
            break;
        case 'undone':
            if ($snapshot() !== $GLOBALS['easyedit_brush_before']) {
                throw new RuntimeException('Brush undo did not restore the original blocks');
            }
            $checkChest();
            break;
        default:
            throw new RuntimeException('Unknown brush test action');
    }
    return true;
};
