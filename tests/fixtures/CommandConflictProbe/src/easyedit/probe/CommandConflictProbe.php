<?php

declare(strict_types=1);

namespace easyedit\probe;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;

final class CommandConflictProbe extends PluginBase
{
	protected function onEnable(): void
	{
		$command = new class("/draw") extends Command {
			public function execute(CommandSender $sender, string $commandLabel, array $args): void
			{
				$sender->sendMessage("Conflict probe");
			}
		};
		$command->setPermission("easyedit.info");
		$this->getServer()->getCommandMap()->register("conflictprobe", $command);
	}
}
