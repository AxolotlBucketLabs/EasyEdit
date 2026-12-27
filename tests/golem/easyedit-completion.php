<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\CommandManager;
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
	foreach (CommandManager::getCommands() as $command) {
		$description = $command->getDescription();
		if (!is_string($description)) {
			throw new RuntimeException("Unexpected command description");
		}
		$commands[] = new CommandData($command->getLabel(), $description, 0, CommandPermissions::NORMAL, null, [
			new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)])
		], []);
	}
	$packet = AvailableCommandsPacketAssembler::assemble($commands, [], []);
	$event = new DataPacketSendEvent([$player->getNetworkSession()], [$packet]);
	$event->call();
	$result = AvailableCommandsPacketDisassembler::disassemble($event->getPackets()[0]);
	$completed = [];
	foreach ($result->commandData as $command) {
		$completed[$command->name] = count($command->getOverloads()) > 1;
	}
	foreach (["/sphere", "/brush", "/overlay", "/copy"] as $name) {
		if (!($completed[$name] ?? false)) {
			throw new RuntimeException("EasyEdit command completion was not applied to " . $name);
		}
	}
	return true;
};
