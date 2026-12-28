<?php

namespace platz1de\EasyEdit\command\defaults\utility;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\expanding\DrainTask;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\pattern\block\MaskedBlockGroup;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\pattern\logic\relation\BlockPattern;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use platz1de\EasyEdit\utils\ConfigManager;

class DrainCommand extends EasyEditCommand
{
	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([[CommandCompletion::choice("mode", ["selection", "connected"], true)]], $this->getKnownFlags($session));
	}

	public function __construct()
	{
		parent::__construct("/drain", [KnownPermissions::PERMISSION_EDIT, KnownPermissions::PERMISSION_GENERATE]);
	}

	/**
	 * @param Session               $session
	 * @param CommandFlagCollection $flags
	 */
	public function process(Session $session, CommandFlagCollection $flags): void
	{
		if ($flags->hasFlag("selection") || ConfigManager::builderToolsCompatibility() && !$flags->hasFlag("connected")) {
			$pattern = new BlockPattern(new MaskedBlockGroup([BlockTypeIds::WATER, BlockTypeIds::LAVA]), [StaticBlock::from(VanillaBlocks::AIR())]);
			$session->runSettingTask(new SetTask($session->getSelection(), $pattern));
			return;
		}
		$session->runSettingTask(new DrainTask($session->asPlayer()->getWorld()->getFolderName(), BlockVector::fromVector($session->asPlayer()->getPosition())));
	}

	/**
	 * @param Session $session
	 * @return CommandFlag[]
	 */
	public function getKnownFlags(Session $session): array
	{
		return ["selection" => new SingularCommandFlag("selection", [], "s"), "connected" => new SingularCommandFlag("connected", [], "c")];
	}

	/**
	 * @param CommandFlagCollection $flags
	 * @param Session               $session
	 * @param string[]              $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		if (count($args) === 1 && in_array($args[0], ["selection", "connected"], true) && !$flags->hasFlag($args[0])) {
			yield $this->getKnownFlags($session)[$args[0]];
			return;
		}
		if ($args !== []) {
			throw new InvalidUsageException();
		}
		yield from [];
	}
}
