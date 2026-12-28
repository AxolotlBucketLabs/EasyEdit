<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\selection;

final class PolygonGeometry
{
	public const MAX_POINTS = 64;
	public const MAX_COLUMNS = 65536;

	/** @param list<array{int, int}> $points */
	public static function isValid(array $points): bool
	{
		$count = count($points);
		if ($count < 3 || $count > self::MAX_POINTS) {
			return false;
		}
		$xs = array_column($points, 0);
		$zs = array_column($points, 1);
		if ((max($xs) - min($xs) + 1) * (max($zs) - min($zs) + 1) > self::MAX_COLUMNS) {
			return false;
		}
		$area = 0;
		for ($i = 0; $i < $count; ++$i) {
			$a = $points[$i];
			$b = $points[($i + 1) % $count];
			if ($a === $b) {
				return false;
			}
			if (self::cross($a, $b, $points[($i + 2) % $count]) === 0) {
				return false;
			}
			$area += $a[0] * $b[1] - $b[0] * $a[1];
			for ($j = $i + 1; $j < $count; ++$j) {
				if ($points[$j] === $a) {
					return false;
				}
				if ($j === $i + 1 || ($i === 0 && $j === $count - 1)) {
					continue;
				}
				if (self::intersects($a, $b, $points[$j], $points[($j + 1) % $count])) {
					return false;
				}
			}
		}
		return $area !== 0;
	}

	/**
	 * @param array{int, int} $a
	 * @param array{int, int} $b
	 * @param array{int, int} $p
	 */
	private static function cross(array $a, array $b, array $p): int
	{
		return ($b[0] - $a[0]) * ($p[1] - $a[1]) - ($b[1] - $a[1]) * ($p[0] - $a[0]);
	}

	/**
	 * @param array{int, int} $a
	 * @param array{int, int} $b
	 * @param array{int, int} $p
	 */
	private static function onSegment(array $a, array $b, array $p): bool
	{
		return self::cross($a, $b, $p) === 0
			&& $p[0] >= min($a[0], $b[0]) && $p[0] <= max($a[0], $b[0])
			&& $p[1] >= min($a[1], $b[1]) && $p[1] <= max($a[1], $b[1]);
	}

	/**
	 * @param array{int, int} $a
	 * @param array{int, int} $b
	 * @param array{int, int} $c
	 * @param array{int, int} $d
	 */
	private static function intersects(array $a, array $b, array $c, array $d): bool
	{
		$abC = self::cross($a, $b, $c);
		$abD = self::cross($a, $b, $d);
		$cdA = self::cross($c, $d, $a);
		$cdB = self::cross($c, $d, $b);
		return (($abC < 0 && $abD > 0 || $abC > 0 && $abD < 0)
			&& ($cdA < 0 && $cdB > 0 || $cdA > 0 && $cdB < 0))
			|| self::onSegment($a, $b, $c) || self::onSegment($a, $b, $d)
			|| self::onSegment($c, $d, $a) || self::onSegment($c, $d, $b);
	}

	/**
	 * Block centers on the boundary are included.
	 * @param list<array{int, int}> $points
	 */
	public static function contains(array $points, int $x, int $z): bool
	{
		$inside = false;
		$count = count($points);
		for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
			$a = $points[$j];
			$b = $points[$i];
			if (self::onSegment($a, $b, [$x, $z])) {
				return true;
			}
			if (($a[1] > $z) !== ($b[1] > $z)) {
				$cross = self::cross($a, $b, [$x, $z]);
				if (($b[1] > $a[1] && $cross > 0) || ($b[1] < $a[1] && $cross < 0)) {
					$inside = !$inside;
				}
			}
		}
		return $inside;
	}
}
