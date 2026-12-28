<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\utils;

use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\math\BlockOffsetVector;
use platz1de\EasyEdit\math\BlockVector;
use pocketmine\utils\Limits;

final class WorldBounds
{
	public static function checkHorizontalOffset(BlockVector $min, BlockVector $max, BlockOffsetVector $offset): void
	{
		if ($offset->x < Limits::INT32_MIN - $min->x || $offset->x > Limits::INT32_MAX - $max->x
			|| $offset->z < Limits::INT32_MIN - $min->z || $offset->z > Limits::INT32_MAX - $max->z) {
			throw new InvalidUsageException();
		}
	}
}
