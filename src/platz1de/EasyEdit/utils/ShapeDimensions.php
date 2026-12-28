<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\utils;

use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\math\OffGridBlockVector;
use pocketmine\utils\Limits;

final class ShapeDimensions
{
	public static function checkRadius(OffGridBlockVector $center, float $radius): void
	{
		$available = min(
			$center->x - Limits::INT32_MIN,
			Limits::INT32_MAX - $center->x,
			$center->z - Limits::INT32_MIN,
			Limits::INT32_MAX - $center->z
		);
		if (!is_finite($radius) || $radius < 0 || ceil($radius) > $available) {
			throw new InvalidUsageException();
		}
	}

	public static function checkHeight(int $height): void
	{
		// Heights are serialized as signed 32-bit integers.
		if ($height < 1 || $height > Limits::INT32_MAX) {
			throw new InvalidUsageException();
		}
	}

	public static function normalizeThickness(float $thickness): float
	{
		if (!is_finite($thickness) || $thickness < 0) {
			throw new InvalidUsageException();
		}
		// No shape can be wider than the horizontal world coordinate range.
		return min($thickness, (float) (Limits::INT32_MAX - Limits::INT32_MIN + 1));
	}
}
