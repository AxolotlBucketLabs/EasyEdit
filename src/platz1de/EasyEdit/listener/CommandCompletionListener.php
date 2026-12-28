<?php

namespace platz1de\EasyEdit\listener;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\session\SessionManager;
use pocketmine\event\EventPriority;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\Server;
use Throwable;

final class CommandCompletionListener
{
	public static function init(): void
	{
		Server::getInstance()->getPluginManager()->registerEvent(
			DataPacketSendEvent::class,
			self::onPacketSend(...),
			EventPriority::HIGHEST,
			EasyEdit::getInstance()
		);
	}

	private static function onPacketSend(DataPacketSendEvent $event): void
	{
		$player = null;
		foreach ($event->getTargets() as $target) {
			if (($candidate = $target->getPlayer()) !== null && $candidate->isOnline()) {
				$player = $candidate;
				break;
			}
		}
		if ($player === null) {
			return;
		}

		$packets = $event->getPackets();
		$changed = false;
		foreach ($packets as $index => $packet) {
			if (!$packet instanceof AvailableCommandsPacket) {
				continue;
			}
			try {
				$data = AvailableCommandsPacketDisassembler::disassemble($packet);
				// Leave packets containing unreferenced protocol data untouched.
				if ($data->unusedHardEnumValues !== [] || $data->unusedPostfixes !== [] ||
					$data->unusedHardEnums !== [] || $data->unusedSoftEnums !== [] ||
					$data->unusedChainedSubCommandData !== [] || $data->unusedChainedSubCommandValues !== [] ||
					$data->repeatedEnumConstraints !== []) {
					continue;
				}
				$updated = false;
				foreach ($data->commandData as $commandData) {
					$command = Server::getInstance()->getCommandMap()->getCommand($commandData->name);
					if (!$command instanceof EasyEditCommand ||
						($command->getLabel() !== $commandData->name && !in_array($commandData->name, $command->getAliases(), true)) ||
						$command->getDescription() !== $commandData->description) {
						continue;
					}
					try {
						$commandData->overloads = $command->getCompletionOverloads(SessionManager::get($player));
						$updated = true;
					} catch (Throwable $error) {
						EasyEdit::getInstance()->getLogger()->debug("Could not update suggestions for " . $commandData->name . ": " . $error->getMessage());
					}
				}
				if ($updated) {
					$packets[$index] = AvailableCommandsPacketAssembler::assemble($data->commandData, [], []);
					$changed = true;
				}
			} catch (Throwable $error) {
				EasyEdit::getInstance()->getLogger()->debug("Could not update command suggestions: " . $error->getMessage());
			}
		}
		if ($changed) {
			$event->setPackets($packets);
		}
	}
}
