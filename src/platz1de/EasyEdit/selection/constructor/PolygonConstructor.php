<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\selection\constructor;

use Closure;
use platz1de\EasyEdit\math\BlockOffsetVector;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\PolygonGeometry;
use platz1de\EasyEdit\selection\SelectionContext;
use pocketmine\world\World;

class PolygonConstructor extends ShapeConstructor
{
	/** @param list<array{int, int}> $points */
	public function __construct(
		Closure $closure,
		private array $points,
		private BlockVector $min,
		private BlockVector $max,
		private SelectionContext $context,
		private ?BlockOffsetVector $translation = null
	) {
		parent::__construct($closure);
	}

	public function getBlockCount(): int
	{
		$count = 0;
		for ($x = $this->min->x; $x <= $this->max->x; ++$x) {
			for ($z = $this->min->z; $z <= $this->max->z; ++$z) {
				$wall = $this->isWall($x, $z);
				for ($y = $this->min->y; $y <= $this->max->y; ++$y) {
					if ($this->includes($x, $y, $z, $wall)) {
						++$count;
					}
				}
			}
		}
		return $count;
	}

	private function isWall(int $x, int $z): bool
	{
		if (!PolygonGeometry::contains($this->points, $x, $z)) {
			return true;
		}
		$thickness = max(1, (int) $this->context->getSideThickness());
		for ($i = 1; $i <= $thickness; ++$i) {
			if (!PolygonGeometry::contains($this->points, $x - $i, $z)
				|| !PolygonGeometry::contains($this->points, $x + $i, $z)
				|| !PolygonGeometry::contains($this->points, $x, $z - $i)
				|| !PolygonGeometry::contains($this->points, $x, $z + $i)) {
				return true;
			}
		}
		return false;
	}

	private function includes(int $x, int $y, int $z, bool $wall): bool
	{
		if (!PolygonGeometry::contains($this->points, $x, $z)) {
			return false;
		}
		$thickness = max(1, (int) $this->context->getSideThickness());
		$vertical = $y - $this->min->y < $thickness || $this->max->y - $y < $thickness;
		$center = $x >= (int) floor(($this->min->x + $this->max->x) / 2)
			&& $x <= (int) ceil(($this->min->x + $this->max->x) / 2)
			&& $y >= (int) floor(($this->min->y + $this->max->y) / 2)
			&& $y <= (int) ceil(($this->min->y + $this->max->y) / 2)
			&& $z >= (int) floor(($this->min->z + $this->max->z) / 2)
			&& $z <= (int) ceil(($this->min->z + $this->max->z) / 2);
		return $this->context->includesFilling() && ($this->context->isFull() || !$wall && !$vertical)
			|| $this->context->includesWalls() && $wall
			|| $this->context->includesAllSides() && $vertical
			|| $this->context->includesCenter() && $center;
	}

	public function needsChunk(int $chunk): bool
	{
		World::getXZ($chunk, $cx, $cz);
		$t = $this->translation ?? BlockOffsetVector::zero();
		return ($cx << 4) <= $this->max->x + $t->x && ($cx << 4) + 15 >= $this->min->x + $t->x
			&& ($cz << 4) <= $this->max->z + $t->z && ($cz << 4) + 15 >= $this->min->z + $t->z;
	}

	public function moveTo(int $chunk): void
	{
		World::getXZ($chunk, $cx, $cz);
		$t = $this->translation ?? BlockOffsetVector::zero();
		$closure = $this->closure;
		for ($x = max($this->min->x, ($cx << 4) - $t->x); $x <= min($this->max->x, ($cx << 4) + 15 - $t->x); ++$x) {
			for ($z = max($this->min->z, ($cz << 4) - $t->z); $z <= min($this->max->z, ($cz << 4) + 15 - $t->z); ++$z) {
				if (!PolygonGeometry::contains($this->points, $x, $z)) {
					continue;
				}
				$wall = $this->isWall($x, $z);
				for ($y = $this->min->y; $y <= $this->max->y; ++$y) {
					$targetY = $y + $t->y;
					if ($targetY >= World::Y_MIN && $targetY < World::Y_MAX && $this->includes($x, $y, $z, $wall)) {
						$closure($x + $t->x, $targetY, $z + $t->z);
					}
				}
			}
		}
	}

	public function offset(BlockOffsetVector $offset): ShapeConstructor
	{
		$t = $this->translation ?? BlockOffsetVector::zero();
		return new self($this->closure, $this->points, $this->min, $this->max, $this->context,
			new BlockOffsetVector($t->x + $offset->x, $t->y + $offset->y, $t->z + $offset->z));
	}
}
