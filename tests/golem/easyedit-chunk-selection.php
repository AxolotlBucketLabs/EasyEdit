<?php

declare(strict_types=1);

use platz1de\EasyEdit\session\SessionManager;
use pocketmine\world\World;

return static function ($agent, array $params): bool {
    $player = $agent->getServer()->getPlayerExact('EasyChunk');
    if ($player === null) {
        throw new RuntimeException('Test player unavailable');
    }
    $selection = SessionManager::get($player)->getSelection();
    $min = $selection->getPos1();
    $max = $selection->getPos2();
    if ([$min->x, $min->y, $min->z, $max->x, $max->y, $max->z] !== [-16, World::Y_MIN, -32, 31, World::Y_MAX - 1, 15]) {
        throw new RuntimeException('Chunk selection did not cover the expected bounds');
    }
    return true;
};
