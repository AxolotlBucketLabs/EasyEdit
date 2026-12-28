<?php

namespace platz1de\EasyEdit\selection;

use Closure;
use Generator;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\constructor\LinearConstructor;
use platz1de\EasyEdit\selection\constructor\SingleBlockConstructor;
use pocketmine\world\World;

class LinearSelection extends Selection
{
	/**
	 * @param string      $world
	 * @param BlockVector $start
	 * @param BlockVector $end
	 */
	public function __construct(string $world, BlockVector $start, BlockVector $end)
	{
		parent::__construct($world, $start, $end);
	}

	protected function update(): void
	{
		//Stop messing with our positions
	}

	/**
	 * @return int[]
	 */
	public function getNeededChunks(): array
	{
		$chunks = [];
		foreach (LinearPath::between($this->pos1, $this->pos2) as $pos) {
			$chunk = World::chunkHash(((int) $pos->x) >> 4, ((int) $pos->z) >> 4);
			$chunks[$chunk] = $chunk;
		}
		return array_values($chunks);
	}

	public function asShapeConstructors(Closure $closure, SelectionContext $context): Generator
	{
		if ($this->pos1->x === $this->pos2->x && $this->pos1->y === $this->pos2->y && $this->pos1->z === $this->pos2->z) {
			yield new SingleBlockConstructor($closure, $this->pos1);
		} else {
			yield new LinearConstructor($this->pos1, $this->pos2, $closure);
		}
	}
}
