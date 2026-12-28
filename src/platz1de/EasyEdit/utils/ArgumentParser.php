<?php

namespace platz1de\EasyEdit\utils;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\NumericArgument;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\session\Session;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Limits;
use pocketmine\world\World;

class ArgumentParser
{
	public static function parseCoordinates(Session $session, string $x, string $y, string $z): Vector3
	{
		return self::parseCoordinatesNonRounded($session, $x, $y, $z)->floor();
	}

	/**
	 * In most cases, you want the normal parseCoordinates instead (worldedit normally uses blocks when editing so...)
	 */
	public static function parseCoordinatesNonRounded(Session $session, string $x, string $y, string $z): Vector3
	{
		foreach ([$x, $y, $z] as $coordinate) {
			$number = str_starts_with($coordinate, "~") || str_starts_with($coordinate, "^") ? substr($coordinate, 1) : $coordinate;
			if ($number !== "" && (!is_numeric($number) || !is_finite((float) $number))) {
				throw new InvalidUsageException();
			}
			if ($coordinate === "") {
				throw new InvalidUsageException();
			}
		}
		$player = $session->asPlayer();
		if ($x !== "" && $x[0] === "^") {
			//really weird directional coordinates, this essentially rotates the whole coordinate system
			if (($y[0] ?? "") !== "^" || ($z[0] ?? "") !== "^") {
				throw new InvalidUsageException();
			}
			$d = $player->getDirectionVector();
			$coordinates = $player->getEyePos()
				->addVector((new Vector3(-$d->getZ(), 0, $d->getX()))->normalize()->multiply((float) substr($x, 1)))
				->addVector($player->getDirectionVector()->cross(new Vector3($d->getZ(), 0, -$d->getX()))->normalize()->multiply((float) substr($y, 1)))
				->addVector($player->getDirectionVector()->multiply((float) substr($z, 1)));
			return self::validateCoordinates($coordinates);
		}
		if (str_starts_with($y, "^") || str_starts_with($z, "^")) {
			throw new InvalidUsageException();
		}
		return self::validateCoordinates(new Vector3(self::parseCoordinate($player->getPosition()->getX(), $x), self::parseCoordinate($player->getPosition()->getY(), $y), self::parseCoordinate($player->getPosition()->getZ(), $z)));
	}

	private static function validateCoordinates(Vector3 $coordinates): Vector3
	{
		if (!is_finite($coordinates->x) || !is_finite($coordinates->y) || !is_finite($coordinates->z)
			|| $coordinates->x < Limits::INT32_MIN || $coordinates->x >= Limits::INT32_MAX + 1.0
			|| $coordinates->z < Limits::INT32_MIN || $coordinates->z >= Limits::INT32_MAX + 1.0
			|| $coordinates->y < (float) PHP_INT_MIN || $coordinates->y >= (float) PHP_INT_MAX) {
			throw new InvalidUsageException();
		}
		return $coordinates;
	}

	private static function parseCoordinate(float $player, string $coordinate): float
	{
		if ($coordinate === "") {
			return 0;
		}

		if ($coordinate[0] === "~") {
			return $player + (float) substr($coordinate, 1);
		}
		return (float) $coordinate;
	}

	/**
	 * @param Session     $session
	 * @param string|null $args1
	 * @param string|null $args2
	 * @param int|null    $amount
	 * @return OffGridBlockVector
	 */
	public static function parseDirectionVector(Session $session, ?string $args1 = null, ?string $args2 = null, ?int &$amount = null): OffGridBlockVector
	{
		$amount = 1;
		if (is_numeric($args1)) {
			$amount = NumericArgument::parseInt($args1);
			$direction = $args2;
		} else {
			$direction = $args1;
			if ($args2 !== null) {
				$amount = NumericArgument::parseInt($args2);
			}
		}
		$facing = self::parseFacing($session, $direction);
		$max = $facing === Facing::UP || $facing === Facing::DOWN
			? World::Y_MAX - 1 - World::Y_MIN
			: Limits::INT32_MAX - Limits::INT32_MIN;
		if ($amount < -$max || $amount > $max) {
			throw new InvalidUsageException();
		}
		return OffGridBlockVector::zero()->getSide($facing, $amount);
	}

	/**
	 * @param Session     $session
	 * @param string|null $direction
	 * @return int
	 */
	public static function parseFacing(Session $session, ?string $direction = null): int
	{
		return match (strtolower($direction ?? "")) {
			"north", "n", "-z" => Facing::NORTH,
			"south", "s", "z", "+z" => Facing::SOUTH,
			"east", "e", "x", "+x" => Facing::EAST,
			"west", "w", "-x" => Facing::WEST,
			"up", "u", "y", "+y" => Facing::UP,
			"down", "d", "-y" => Facing::DOWN,
			"" => VectorUtils::getFacing($session->asPlayer()->getLocation()),
			default => throw new InvalidUsageException()
		};
	}
}
