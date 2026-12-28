<?php

declare(strict_types=1);

use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\data\bedrock\BiomeIds;
use pocketmine\item\VanillaItems;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld();
    if ($world === null) {
        throw new RuntimeException('Test world unavailable');
    }
    $positions = [[271, 90, 271], [271, 91, 271], [272, 90, 271], [272, 91, 271]];
    $original = [BiomeIds::PLAINS, BiomeIds::FOREST, BiomeIds::OCEAN, BiomeIds::TAIGA];
    $chunkAt = static function (int $x, int $z) use ($world) {
        return $world->loadChunk($x >> 4, $z >> 4) ?? throw new RuntimeException('Test chunk unavailable');
    };
    if ($params['action'] === 'setup') {
        foreach ($positions as $i => [$x, $y, $z]) {
            $chunkAt($x, $z)->setBiomeId($x & 15, $y, $z & 15, $original[$i]);
        }
        $chunkAt(270, 271)->setBiomeId(270 & 15, 90, 271 & 15, BiomeIds::RIVER);
        $world->setBlockAt(271, 90, 271, VanillaBlocks::CHEST());
        $chest = $world->getTileAt(271, 90, 271);
        if (!$chest instanceof Chest) {
            throw new RuntimeException('Test chest was not created');
        }
        $chest->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
        return true;
    }
    if ($params['action'] === 'persist') {
        $player = $agent->getServer()->getPlayerExact('EasyBiome');
        if ($player === null) {
            throw new RuntimeException('Test player unavailable');
        }
        $player->teleport(new Position(320, 90, 320, $world));
        $world->save(true);
        foreach ([16, 17] as $chunkX) {
            if (!$world->unloadChunk($chunkX, 16, false, true) || $world->loadChunk($chunkX, 16) === null) {
                throw new RuntimeException('Test chunk could not be reloaded');
            }
        }
    }
    foreach ($positions as $i => [$x, $y, $z]) {
        $expected = $params['action'] === 'undone' ? $original[$i] : BiomeIds::DESERT;
        $actual = $chunkAt($x, $z)->getBiomeId($x & 15, $y, $z & 15);
        if ($actual !== $expected) {
            throw new RuntimeException("Unexpected biome at $x $y $z: $actual, expected $expected");
        }
    }
    $chest = $world->getTileAt(271, 90, 271);
    if ($chunkAt(270, 271)->getBiomeId(270 & 15, 90, 271 & 15) !== BiomeIds::RIVER || !$chest instanceof Chest
        || $chest->getInventory()->getItem(0)->getTypeId() !== VanillaItems::DIAMOND()->getTypeId()
        || $chest->getInventory()->getItem(0)->getCount() !== 3) {
        throw new RuntimeException('Biome edit changed an adjacent biome or tile');
    }
    return true;
};
