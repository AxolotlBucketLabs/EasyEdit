<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\selection;

use Closure;
use Generator;
use InvalidArgumentException;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\constructor\PolygonConstructor;
use platz1de\EasyEdit\selection\constructor\ShapeConstructor;
use platz1de\EasyEdit\selection\cubic\CubicChunkLoader;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;

class PolygonSelection extends Selection
{
	use CubicChunkLoader;

	/** @var list<BlockVector> */
	private array $points = [];

	public function isValid(): bool
	{
		return count($this->points) >= 3;
	}

	/** @return list<array{int, int}> */
	public function getColumns(): array
	{
		return array_map(static fn(BlockVector $point): array => [$point->x, $point->z], $this->points);
	}

	public function setPos(BlockVector $pos, int $number): void
	{
		$points = $number === 1 ? [] : $this->points;
		foreach ($points as $point) {
			if ($point->x === $pos->x && $point->z === $pos->z) {
				throw new InvalidArgumentException("Duplicate polygon vertex");
			}
		}
		$points[] = clone $pos;
		$columns = array_map(static fn(BlockVector $point): array => [$point->x, $point->z], $points);
		$xs = array_column($columns, 0);
		$zs = array_column($columns, 1);
		if (count($points) > PolygonGeometry::MAX_POINTS
			|| (max($xs) - min($xs) + 1) * (max($zs) - min($zs) + 1) > PolygonGeometry::MAX_COLUMNS
			|| count($points) >= 3 && !PolygonGeometry::isValid($columns)) {
			throw new InvalidArgumentException("Invalid polygon");
		}
		$this->points = $points;
		$ys = array_map(static fn(BlockVector $point): int => $point->y, $points);
		$this->pos1 = new BlockVector(min($xs), min($ys), min($zs));
		$this->pos2 = new BlockVector(max($xs), max($ys), max($zs));
	}

	/**
	 * @param Closure $closure
	 * @return Generator<ShapeConstructor>
	 */
	public function asShapeConstructors(Closure $closure, SelectionContext $context): Generator
	{
		if ($this->isValid() && !$context->isEmpty()) {
			yield new PolygonConstructor($closure, $this->getColumns(), $this->pos1, $this->pos2, $context);
		}
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		parent::putData($stream);
		$stream->putInt(count($this->points));
		foreach ($this->points as $point) {
			$stream->putBlockVector($point);
		}
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		parent::parseData($stream);
		$count = $stream->getInt();
		if ($count < 3 || $count > PolygonGeometry::MAX_POINTS) {
			throw new InvalidArgumentException("Invalid polygon vertex count");
		}
		$this->points = [];
		for ($i = 0; $i < $count; ++$i) {
			$this->points[] = $stream->getBlockVector();
		}
		if (!PolygonGeometry::isValid($this->getColumns())) {
			throw new InvalidArgumentException("Invalid polygon");
		}
	}
}
