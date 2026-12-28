<?php

namespace platz1de\EasyEdit\command\defaults\utility;

use Generator;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\utils\ItemInfoUtil;
use pocketmine\data\bedrock\item\ItemTypeSerializeException;

class ItemInfoCommand extends EasyEditCommand
{
	public function __construct(bool $builderToolsCompatibility = false)
	{
		parent::__construct("/iteminfo", [KnownPermissions::PERMISSION_UTIL], $builderToolsCompatibility ? ["/id"] : []);
	}


	/**
	 * @param Session               $session
	 * @param CommandFlagCollection $flags
	 */
	public function process(Session $session, CommandFlagCollection $flags): void
	{
		$itemInHand = $session->asPlayer()->getInventory()->getItemInHand();
		if ($itemInHand->isNull()) {
			$session->sendMessage("item-info-empty");
			return;
		}
		try {
			$session->sendMessage("item-info", ItemInfoUtil::createItemInfo($itemInHand));
		} catch (ItemTypeSerializeException) {
			$session->sendMessage("item-info-unavailable");
		}
	}

	/**
	 * @param Session $session
	 * @return CommandFlag[]
	 */
	public function getKnownFlags(Session $session): array
	{
		return [];
	}

	/**
	 * @param CommandFlagCollection $flags
	 * @param Session               $session
	 * @param string[]              $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		yield from [];
	}
}
