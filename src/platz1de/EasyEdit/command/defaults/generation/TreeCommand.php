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
use platz1de\EasyEdit\pattern\functional\PlannedPattern;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\Session;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\utils\Random;
use pocketmine\world\generator\object\TreeFactory;
use pocketmine\world\generator\object\TreeType;
use pocketmine\world\World;

class TreeCommand extends EasyEditCommand
{
	private const TYPES = ["oak" => TreeType::OAK, "birch" => TreeType::BIRCH, "jungle" => TreeType::JUNGLE, "spruce" => TreeType::SPRUCE];

	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([
			[CommandCompletion::choice("type", array_keys(self::TYPES)), CommandParameter::standard("seed", AvailableCommandsPacket::ARG_TYPE_INT, 0, true)],
			[CommandCompletion::choice("action", ["list"])]
		], []);
	}

	public function __construct()
	{
		parent::__construct("/tree", [KnownPermissions::PERMISSION_GENERATE, KnownPermissions::PERMISSION_EDIT]);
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
		$types = self::TYPES;
		if (count($args) === 1 && strtolower($args[0]) === "list") {
			$session->sendMessage("tree-list", ["{types}" => implode(", ", array_keys($types))]);
			return;
		}
		if (count($args) < 1 || count($args) > 2 || !isset($types[strtolower($args[0])])
			|| isset($args[1]) && filter_var($args[1], FILTER_VALIDATE_INT) === false) {
			throw new InvalidUsageException();
		}
		$player = $session->asPlayer();
		$world = $player->getWorld();
		$pos = BlockVector::fromVector($player->getPosition());
		if (!$world->isInWorld($pos->x, $pos->y - 1, $pos->z) || !$world->isInWorld($pos->x, $pos->y + 16, $pos->z)) {
			$session->sendMessage("generation-unavailable");
			return;
		}
		for ($cx = ($pos->x - 8) >> 4; $cx <= ($pos->x + 8) >> 4; ++$cx) {
			for ($cz = ($pos->z - 8) >> 4; $cz <= ($pos->z + 8) >> 4; ++$cz) {
				if (!$world->isChunkLoaded($cx, $cz)) {
					$session->sendMessage("generation-unavailable");
					return;
				}
			}
		}
		$random = isset($args[1]) ? new Random((int) $args[1]) : new Random();
		$tree = TreeFactory::get($random, $types[strtolower($args[0])]);
		$transaction = $tree?->getBlockTransaction($world, $pos->x, $pos->y, $pos->z, $random);
		if ($transaction === null) {
			$session->sendMessage("generation-unavailable");
			return;
		}
		$entries = [];
		foreach ($transaction->getBlocks() as [$x, $y, $z, $block]) {
			if (abs($x - $pos->x) > 8 || abs($z - $pos->z) > 8 || $y < $pos->y - 1 || $y > $pos->y + 16
				|| $world->getTileAt($x, $y, $z) !== null || count($entries) >= PlannedPattern::MAX_BLOCKS) {
				$session->sendMessage("generation-unavailable");
				return;
			}
			$entries[] = [$x, $y, $z, $block->getStateId(), $world->getBlockAt($x, $y, $z)->getStateId()];
		}
		$selection = new Cube($world->getFolderName(), $pos->add(-8, -1, -8), $pos->add(8, 16, 8));
		$session->runSettingTask(new SetTask($selection, new PlannedPattern($entries)));
		yield from [];
	}
}
