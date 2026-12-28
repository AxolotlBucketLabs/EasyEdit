<?php

namespace platz1de\EasyEdit\command\defaults\selection;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;

class SelectionModeCommand extends EasyEditCommand
{
	private const MODES = ["cuboid", "extend", "poly"];

	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([[CommandCompletion::choice("mode", self::MODES)]], []);
	}

	public function __construct()
	{
		parent::__construct("/sel", [KnownPermissions::PERMISSION_SELECT], ["/selection"]);
	}

	public function process(Session $session, CommandFlagCollection $flags): void
	{
	}

	/** @return CommandFlag[] */
	public function getKnownFlags(Session $session): array
	{
		return [];
	}

	/** @return Generator<CommandFlag> */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		if (count($args) !== 1 || !in_array($args[0], self::MODES, true)) {
			throw new InvalidUsageException();
		}
		$session->setSelectionMode($args[0]);
		$session->sendMessage("selection-mode", ["{mode}" => $args[0]]);
		yield from [];
	}
}
