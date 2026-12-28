<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\generation;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\functional\IslandPattern;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\block\VanillaBlocks;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\world\World;

class IslandCommand extends EasyEditCommand
{
	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([[
			CommandParameter::standard("radius", AvailableCommandsPacket::ARG_TYPE_INT),
			CommandParameter::standard("depth", AvailableCommandsPacket::ARG_TYPE_INT, 0, true),
			CommandParameter::standard("seed", AvailableCommandsPacket::ARG_TYPE_INT, 0, true)
		]], []);
	}

	public function __construct()
	{
		parent::__construct("/island", [KnownPermissions::PERMISSION_GENERATE, KnownPermissions::PERMISSION_EDIT]);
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
		if (count($args) < 1 || count($args) > 3 || !ctype_digit($args[0])
			|| isset($args[1]) && !ctype_digit($args[1]) || isset($args[2]) && filter_var($args[2], FILTER_VALIDATE_INT) === false) {
			throw new InvalidUsageException();
		}
		$radius = (int) $args[0];
		$depth = isset($args[1]) ? (int) $args[1] : 8;
		if ($radius < 1 || $radius > 32 || $depth < 1 || $depth > 16) {
			throw new InvalidUsageException();
		}
		$pos = BlockVector::fromVector($session->asPlayer()->getPosition());
		if ($pos->y - $depth < World::Y_MIN) {
			$session->sendMessage("generation-unavailable");
			return;
		}
		$seed = isset($args[2]) ? (int) $args[2] : random_int(0, 2147483647);
		$pattern = new IslandPattern($pos->x, $pos->y, $pos->z, $radius, $depth, $seed,
			VanillaBlocks::GRASS()->getStateId(), VanillaBlocks::DIRT()->getStateId(), VanillaBlocks::STONE()->getStateId());
		$selection = new Cube($session->asPlayer()->getWorld()->getFolderName(), $pos->add(-$radius, -$depth, -$radius), $pos->add($radius, 0, $radius));
		$session->runSettingTask(new SetTask($selection, $pattern));
		yield from [];
	}
}
