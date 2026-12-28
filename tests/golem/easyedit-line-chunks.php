<?php

declare(strict_types=1);

use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\math\VoxelRayTrace;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
    [$a, $b] = $params["points"];
    $expected = [];
    foreach (VoxelRayTrace::betweenPoints(
        (new Vector3(...$a))->add(0.5, 0.5, 0.5),
        (new Vector3(...$b))->add(0.5, 0.5, 0.5)
    ) as $point) {
        $expected["$point->x,$point->y,$point->z"] = true;
    }
    for ($x = min($a[0], $b[0]) - 1; $x <= max($a[0], $b[0]) + 1; ++$x) {
        for ($y = min($a[1], $b[1]) - 1; $y <= max($a[1], $b[1]) + 1; ++$y) {
            for ($z = min($a[2], $b[2]) - 1; $z <= max($a[2], $b[2]) + 1; ++$z) {
                if ($params["action"] === "setup") {
                    $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                } else {
                    $stone = $world->getBlockAt($x, $y, $z)->isSameState(VanillaBlocks::STONE());
                    if ($stone !== isset($expected["$x,$y,$z"])) {
                        throw new RuntimeException("Unexpected line block at $x,$y,$z");
                    }
                }
            }
        }
    }
    if ($params["action"] === "setup") {
        $world->setBlockAt($a[0], $a[1] - 1, $a[2], VanillaBlocks::GLASS());
    }
    return true;
};
