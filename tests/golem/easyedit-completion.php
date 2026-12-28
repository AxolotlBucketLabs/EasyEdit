<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\CommandManager;
use platz1de\EasyEdit\session\SessionManager;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;

return static function ($agent, array $params): bool {
	$player = $agent->getServer()->getPlayerExact("EasyTest");
	if ($player === null) {
		throw new RuntimeException("Test player is unavailable");
	}
	$commands = [];
	$expected = [];
	$signature = static function (array $overloads): array {
		return array_map(static fn(CommandOverload $overload): array => array_map(
			static fn(CommandParameter $parameter): array => [
				$parameter->paramName, $parameter->paramType, $parameter->isOptional, $parameter->enum?->getValues()
			],
			$overload->getParameters()
		), $overloads);
	};
	foreach (CommandManager::getCommands() as $command) {
		$description = $command->getDescription();
		if (!is_string($description)) {
			throw new RuntimeException("Unexpected command description");
		}
		foreach ([$command->getLabel(), ...$command->getAliases()] as $name) {
			if ($agent->getServer()->getCommandMap()->getCommand($name) !== $command) {
				continue;
			}
			$expected[$name] = $signature($command->getCompletionOverloads(SessionManager::get($player)));
			$commands[] = new CommandData($name, $description, 0, CommandPermissions::NORMAL, null, [
				new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)])
			], []);
		}
	}
	foreach (["/sel", "/tree", "/island", "/decoration", "/schem", "/clearinventory", "/cut", "/insert", "/istack"] as $name) {
		if (!isset($expected[$name])) {
			throw new RuntimeException("Expected registered command is missing from the completion test: " . $name);
		}
	}
	$packet = AvailableCommandsPacketAssembler::assemble($commands, [], []);
	$event = new DataPacketSendEvent([$player->getNetworkSession()], [$packet]);
	$event->call();
	$result = AvailableCommandsPacketDisassembler::disassemble($event->getPackets()[0]);
	foreach ($result->commandData as $command) {
		if (!isset($expected[$command->name]) || $signature($command->getOverloads()) !== $expected[$command->name]) {
			throw new RuntimeException("EasyEdit command completion was not applied to " . $command->name);
		}
		unset($expected[$command->name]);
	}
	if ($expected !== []) {
		throw new RuntimeException("Missing commands in the completion packet");
	}
	return true;
};
