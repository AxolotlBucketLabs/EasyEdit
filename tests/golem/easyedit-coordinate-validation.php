<?php

declare(strict_types=1);

use platz1de\EasyEdit\session\SessionManager;
use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
    switch ($params["action"]) {
        case "setup":
            for ($x = 254; $x <= 260; ++$x) {
                for ($z = 254; $z <= 258; ++$z) {
                    $world->setBlockAt($x, 199, $z, VanillaBlocks::STONE());
                    $world->setBlockAt($x, 200, $z, VanillaBlocks::AIR());
                    $world->setBlockAt($x, 201, $z, VanillaBlocks::AIR());
                }
            }
            break;
        case "selection":
            $cube = SessionManager::get("EasyCoords")->getCube();
            $a = $cube->getPos1();
            $b = $cube->getPos2();
            if ([$a->x, $a->y, $a->z, $b->x, $b->y, $b->z] !== [256, 200, 256, 257, 200, 257]) {
                throw new RuntimeException("Invalid coordinates changed the selection");
            }
            break;
        case "line-empty":
            if (!$world->getBlockAt(258, 200, 256)->isSameState(VanillaBlocks::AIR())) {
                throw new RuntimeException("Invalid line changed the destination");
            }
            break;
        default:
            throw new RuntimeException("Unknown coordinate test action");
    }
    return true;
};
