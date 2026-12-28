<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\generation;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\BlockCommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\functional\DecorationPattern;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\Session;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\utils\ConfigManager;

class DecorationCommand extends EasyEditCommand
{
	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([[
			CommandParameter::standard("block", AvailableCommandsPacket::ARG_TYPE_STRING),
			CommandParameter::standard("radius", AvailableCommandsPacket::ARG_TYPE_INT),
			CommandParameter::standard("density", AvailableCommandsPacket::ARG_TYPE_INT, 0, true),
			CommandParameter::standard("seed", AvailableCommandsPacket::ARG_TYPE_INT, 0, true)
		]], []);
	}

	public function __construct()
	{
		parent::__construct("/decoration", [KnownPermissions::PERMISSION_GENERATE, KnownPermissions::PERMISSION_EDIT], ConfigManager::builderToolsCompatibility() ? ["/d"] : []);
	}

	public function process(Session $session, CommandFlagCollection $flags): void {}

	/** @return CommandFlag[] */
	public function getKnownFlags(Session $session): array { return []; }

	/**
	 * @param string[] $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		if (!$this->testPermission($session->asPlayer(), KnownPermissions::PERMISSION_EDIT)
			|| !$this->testPermission($session->asPlayer(), KnownPermissions::PERMISSION_GENERATE)) {
			return;
		}
		if (count($args) < 2 || count($args) > 4 || !ctype_digit($args[1])
			|| isset($args[2]) && !ctype_digit($args[2]) || isset($args[3]) && filter_var($args[3], FILTER_VALIDATE_INT) === false) {
			throw new InvalidUsageException();
		}
		$radius = (int) $args[1];
		$density = isset($args[2]) ? (int) $args[2] : 90;
		if ($radius < 1 || $radius > 32 || $density > 100) {
			throw new InvalidUsageException();
		}
		$flag = new BlockCommandFlag("block");
		$flag->parseArgument($session, $args[0]);
		$flags->addFlag($flag);
		$state = $flags->getStaticBlockFlag("block")->get();
		$pos = BlockVector::fromVector($session->asPlayer()->getPosition());
		$seed = isset($args[3]) ? (int) $args[3] : random_int(0, 2147483647);
		$selection = new Cube($session->asPlayer()->getWorld()->getFolderName(), $pos->add(-$radius, -16, -$radius), $pos->add($radius, 16, $radius));
		$session->runSettingTask(new SetTask($selection, new DecorationPattern($state, $density, $seed)));
		yield from [];
	}
}
