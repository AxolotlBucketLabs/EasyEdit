<?php

namespace platz1de\EasyEdit\command;

use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\FacingCommandFlag;
use platz1de\EasyEdit\command\flags\FloatCommandFlag;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;

final class CommandCompletion
{
	private static ?CommandHardEnum $directions = null;
	/** @var array<string, CommandHardEnum> */
	private static array $flagEnums = [];
	/** @var array<string, CommandHardEnum> */
	private static array $choices = [];

	/** @param list<string> $values */
	public static function choice(string $name, array $values, bool $optional = false): CommandParameter
	{
		$key = implode("\0", $values);
		$enum = self::$choices[$key] ??= new CommandHardEnum("EasyEditChoice" . substr(hash("sha256", $key), 0, 16), $values);
		return CommandParameter::enum($name, $enum, 0, $optional);
	}

	/**
	 * @param array<string, bool> $order
	 * @param CommandFlag[] $flags
	 * @return CommandOverload[]
	 */
	public static function build(array $order, array $flags): array
	{
		$parameters = [];
		foreach ($order as $name => $required) {
			if (isset($flags[$name])) {
				$parameters[] = self::parameter($name, $flags[$name], !$required);
			}
		}
		$result = [new CommandOverload(false, $parameters)];
		if ($flags === []) {
			return $result;
		}
		foreach ($flags as $name => $flag) {
			$aliases = ["--" . $name, "-" . $flag->getId()];
			foreach ($flag->getAliases() as $alias) {
				$aliases[] = "--" . $alias;
			}
			$aliases = array_values(array_unique($aliases));
			$key = implode("\0", $aliases);
			// Reuse the same enum object across commands so the packet contains one entry per alias set.
			$enum = self::$flagEnums[$key] ??= new CommandHardEnum(
				"EasyEditFlag" . substr(hash("sha256", $key), 0, 16),
				$aliases
			);
			$selector = CommandParameter::enum("flag", $enum, 0);
			$flagParameters = [$selector];
			if ($flag->needsArgument()) {
				$flagParameters[] = self::parameter($name, $flag, false);
			}
			$result[] = new CommandOverload(false, $flagParameters);
		}
		// Flags may be combined in any order. Keep a free-form entry for those combinations.
		$result[] = new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)]);
		return $result;
	}

	/**
	 * @param CommandParameter[][] $positionals
	 * @param CommandFlag[] $flags
	 * @return CommandOverload[]
	 */
	public static function withPositionals(array $positionals, array $flags): array
	{
		$result = [];
		foreach ($positionals as $parameters) {
			$result[] = new CommandOverload(false, $parameters);
		}
		if ($flags === []) {
			return $result;
		}
		// The empty positional overload from build() is replaced by the variants above.
		return [...$result, ...array_slice(self::build([], $flags), 1)];
	}

	/**
	 * @param CommandFlag[] $flags
	 * @return CommandOverload[]
	 */
	public static function directional(array $flags, bool $vertical = false): array
	{
		$direction = self::parameter("direction", new FacingCommandFlag("direction"), false);
		$count = CommandParameter::standard("count", AvailableCommandsPacket::ARG_TYPE_INT);
		$optionalDirection = self::parameter("direction", new FacingCommandFlag("direction"), true);
		$optionalCount = CommandParameter::standard("count", AvailableCommandsPacket::ARG_TYPE_INT, 0, true);
		$positionals = [[$direction, $optionalCount], [$count, $optionalDirection]];
		if ($vertical) {
			$positionals[] = [CommandParameter::enum("action", new CommandHardEnum("EasyEditExtendAction", ["vertical", "vert"]), 0)];
		}
		return self::withPositionals($positionals, $flags);
	}

	private static function parameter(string $name, CommandFlag $flag, bool $optional): CommandParameter
	{
		if ($flag instanceof FacingCommandFlag) {
			return CommandParameter::enum($name, self::$directions ??= new CommandHardEnum(
				"EasyEditDirection",
				["north", "south", "east", "west", "up", "down", "n", "s", "e", "w", "u", "d", "x", "y", "z"]
			), 0, $optional);
		}
		$type = match (true) {
			$flag instanceof FloatCommandFlag => AvailableCommandsPacket::ARG_TYPE_FLOAT,
			$flag instanceof IntegerCommandFlag => AvailableCommandsPacket::ARG_TYPE_INT,
			$flag instanceof SingularCommandFlag => AvailableCommandsPacket::ARG_TYPE_STRING,
			default => AvailableCommandsPacket::ARG_TYPE_STRING
		};
		return CommandParameter::standard($name, $type, 0, $optional);
	}
}
