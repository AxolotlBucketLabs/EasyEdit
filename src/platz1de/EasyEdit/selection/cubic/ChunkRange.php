<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\selection\cubic;

use Countable;
use Generator;
use IteratorAggregate;
use platz1de\EasyEdit\math\BlockVector;
use pocketmine\world\World;

/** @implements IteratorAggregate<int, int> */
final class ChunkRange implements IteratorAggregate, Countable
{
	public function __construct(private BlockVector $min, private BlockVector $max) {}

	/** @return Generator<int, int> */
	public function getIterator(): Generator
	{
		for ($x = $this->min->x >> 4; $x <= $this->max->x >> 4; ++$x) {
			for ($z = $this->min->z >> 4; $z <= $this->max->z >> 4; ++$z) {
				yield World::chunkHash($x, $z);
			}
		}
	}

	public function count(): int
	{
		return max(0, ($this->max->x >> 4) - ($this->min->x >> 4) + 1)
			* max(0, ($this->max->z >> 4) - ($this->min->z >> 4) + 1);
	}
}
