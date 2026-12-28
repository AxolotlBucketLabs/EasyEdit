<?php

namespace platz1de\EasyEdit\math;

use pocketmine\world\World;

class BlockOffsetVector extends BaseVector
{
	protected function validate(int &$x, int &$y, int &$z): void
	{
		$y = min(max($y, World::Y_MIN - World::Y_MAX + 1), World::Y_MAX - 1 - World::Y_MIN);
	}

	public function cubicVolume(): int
	{
		$size = static fn(int $value): int => $value === PHP_INT_MIN || $value === PHP_INT_MAX ? PHP_INT_MAX : abs($value) + 1;
		return self::multiplySaturated($size($this->x), $size($this->y), $size($this->z));
	}

	public function volume(): int
	{
		$magnitude = static fn(int $value): int => $value === PHP_INT_MIN ? PHP_INT_MAX : abs($value);
		return self::multiplySaturated($magnitude($this->x), $magnitude($this->y), $magnitude($this->z));
	}

	/** Multiply non-negative sizes without overflowing into a float. */
	public static function multiplySaturated(int ...$factors): int
	{
		if (in_array(0, $factors, true)) {
			return 0;
		}
		$result = 1;
		foreach ($factors as $factor) {
			if ($factor < 0) {
				throw new \InvalidArgumentException("Expected a non-negative size");
			}
			if ($result > intdiv(PHP_INT_MAX, $factor)) {
				return PHP_INT_MAX;
			}
			$result *= $factor;
		}
		return $result;
	}

	public function cubicSize(): BlockOffsetVector
	{
		return new BlockOffsetVector(abs($this->x) + 1, abs($this->y) + 1, abs($this->z) + 1);
	}

	public function negate(): BlockOffsetVector
	{
		return new BlockOffsetVector(-$this->x, -$this->y, -$this->z);
	}

	public function length(): float
	{
		return sqrt($this->x ** 2 + $this->y ** 2 + $this->z ** 2);
	}
}
