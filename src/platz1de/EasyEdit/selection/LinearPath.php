<?php

namespace platz1de\EasyEdit\selection;

use Generator;
use platz1de\EasyEdit\math\BlockVector;
use pocketmine\math\Vector3;
use pocketmine\math\VoxelRayTrace;

final class LinearPath
{
	/**
	 * @return Generator<int, Vector3>
	 */
	public static function between(BlockVector $start, BlockVector $end): Generator
	{
		if ($start->x === $end->x && $start->y === $end->y && $start->z === $end->z) {
			yield $start->toVector();
			return;
		}
		foreach (VoxelRayTrace::betweenPoints(
			$start->toVector()->add(0.5, 0.5, 0.5),
			$end->toVector()->add(0.5, 0.5, 0.5)
		) as $point) {
			yield $point;
		}
	}
}
