<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\utility;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;

class ClearInventoryCommand extends EasyEditCommand
{
	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([[CommandCompletion::choice("confirmation", ["confirm"])]], []);
	}

	public function __construct()
	{
		parent::__construct("/clearinventory", [KnownPermissions::PERMISSION_CLEAR_INVENTORY], ["/ci"]);
	}

	public function process(Session $session, CommandFlagCollection $flags): void
	{
		$inventory = $session->asPlayer()->getInventory();
		$count = count($inventory->getContents());
		$inventory->clearAll();
		$session->sendMessage("inventory-cleared", ["{count}" => (string) $count]);
	}

	/** @return CommandFlag[] */
	public function getKnownFlags(Session $session): array { return []; }

	/**
	 * @param string[] $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		if ($args !== ["confirm"]) {
			throw new InvalidUsageException();
		}
		yield from [];
	}
}
