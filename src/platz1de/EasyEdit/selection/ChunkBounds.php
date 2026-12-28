<?php

namespace platz1de\EasyEdit\selection;

use platz1de\EasyEdit\math\BlockVector;
use pocketmine\world\World;

final class ChunkBounds
{
    /** @return array{BlockVector, BlockVector} */
    public static function cover(BlockVector $first, BlockVector $second): array
    {
        $minX = min($first->x, $second->x) >> 4;
        $maxX = max($first->x, $second->x) >> 4;
        $minZ = min($first->z, $second->z) >> 4;
        $maxZ = max($first->z, $second->z) >> 4;
        return [
            new BlockVector($minX << 4, World::Y_MIN, $minZ << 4),
            new BlockVector(($maxX << 4) + 15, World::Y_MAX - 1, ($maxZ << 4) + 15)
        ];
    }
}
