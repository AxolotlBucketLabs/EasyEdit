<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\clipboard;

use Generator;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\utils\ConfigManager;

class ClearClipboardCommand extends EasyEditCommand
{
	public function __construct()
	{
		parent::__construct("/clearclipboard", [KnownPermissions::PERMISSION_CLIPBOARD], ConfigManager::builderToolsCompatibility() ? ["/cc"] : []);
	}

	public function process(Session $session, CommandFlagCollection $flags): void
	{
		$session->clearClipboard();
		$session->sendMessage("clipboard-cleared");
	}

	/** @return CommandFlag[] */
	public function getKnownFlags(Session $session): array { return []; }

	/**
	 * @param string[] $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		if ($args !== []) {
			throw new \platz1de\EasyEdit\command\exception\InvalidUsageException();
		}
		yield from [];
	}
}
