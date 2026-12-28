<?php

namespace platz1de\EasyEdit\selection\constructor;

use Closure;
use platz1de\EasyEdit\math\BlockOffsetVector;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\LinearPath;
use pocketmine\math\Vector3;
use pocketmine\world\World;

class LinearConstructor extends ShapeConstructor
{
	/** @var array<int, array{Vector3, string}>|null */
	private ?array $chunkPaths = null;

	public function __construct(private BlockVector $start, private BlockVector $end, Closure $closure)
	{
		parent::__construct($closure);
	}

	public function getBlockCount(): int
	{
		return abs($this->start->x - $this->end->x) + abs($this->start->y - $this->end->y) + abs($this->start->z - $this->end->z) + 1;
	}

	/**
	 * Keep the original ray's steps so each chunk follows the same path at axis crossings.
	 *
	 * @return array<int, array{Vector3, string}>
	 */
	private function getChunkPaths(): array
	{
		if ($this->chunkPaths !== null) {
			return $this->chunkPaths;
		}
		$paths = [];
		$previous = null;
		$previousChunk = null;
		foreach (LinearPath::between($this->start, $this->end) as $point) {
			$chunk = World::chunkHash(((int) $point->x) >> 4, ((int) $point->z) >> 4);
			if ($chunk !== $previousChunk) {
				$paths[$chunk] = [$point, ""];
			} elseif ($previous !== null) {
				$step = match (true) {
					$point->x > $previous->x => 1,
					$point->x < $previous->x => 2,
					$point->y > $previous->y => 3,
					$point->y < $previous->y => 4,
					$point->z > $previous->z => 5,
					default => 6
				};
				$paths[$chunk] = [$paths[$chunk][0], $paths[$chunk][1] . chr($step)];
			}
			$previous = $point;
			$previousChunk = $chunk;
		}
		return $this->chunkPaths = $paths;
	}

	public function moveTo(int $chunk): void
	{
		$path = $this->getChunkPaths()[$chunk] ?? null;
		if ($path === null) {
			return;
		}
		[$start, $steps] = $path;
		$x = (int) $start->x;
		$y = (int) $start->y;
		$z = (int) $start->z;
		$closure = $this->closure;
		$closure($x, $y, $z);
		for ($i = 0, $length = strlen($steps); $i < $length; ++$i) {
			switch (ord($steps[$i])) {
				case 1: ++$x; break;
				case 2: --$x; break;
				case 3: ++$y; break;
				case 4: --$y; break;
				case 5: ++$z; break;
				case 6: --$z; break;
			}
			$closure($x, $y, $z);
		}
	}

	public function needsChunk(int $chunk): bool
	{
		return true;
	}

	public function offset(BlockOffsetVector $offset): ShapeConstructor
	{
		return new self($this->start->offset($offset), $this->end->offset($offset), $this->closure);
	}
}
