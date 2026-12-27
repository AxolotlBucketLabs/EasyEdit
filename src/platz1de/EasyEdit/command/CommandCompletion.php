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

	/**
	 * @param array<string, bool> $order
	 * @param CommandFlag[] $flags
	 * @return CommandOverload[]
	 */
	public static function build(string $scope, array $order, array $flags): array
	{
		$parameters = [];
		foreach ($order as $name => $required) {
			if (isset($flags[$name])) {
				$parameters[] = self::parameter($name, $flags[$name], !$required, $scope);
			}
		}
		$result = [new CommandOverload(false, $parameters)];
		foreach ($flags as $name => $flag) {
			$aliases = ["--" . $name, "-" . $flag->getId()];
			foreach ($flag->getAliases() as $alias) {
				$aliases[] = "--" . $alias;
			}
			$selector = CommandParameter::enum("flag", new CommandHardEnum(
				"EasyEditFlag" . substr(hash("sha256", $scope . ":" . $name), 0, 16),
				array_values(array_unique($aliases))
			), 0);
			$flagParameters = [$selector];
			if ($flag->needsArgument()) {
				$flagParameters[] = self::parameter($name, $flag, false, $scope);
			}
			$result[] = new CommandOverload(false, $flagParameters);
		}
		// Flags may be combined in any order. Keep a free-form entry for those combinations.
		$result[] = new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)]);
		return $result;
	}

	private static function parameter(string $name, CommandFlag $flag, bool $optional, string $scope): CommandParameter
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
