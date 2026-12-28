<?php

namespace platz1de\EasyEdit\command\defaults\utility;

use Generator;
use InvalidArgumentException;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\FlagArgumentParser;
use platz1de\EasyEdit\command\flags\BlockCommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\command\flags\StringCommandFlag;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\LinearSelection;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\task\pathfinding\PathfindingTask;
use platz1de\EasyEdit\utils\ArgumentParser;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;

class LineCommand extends EasyEditCommand
{
	use FlagArgumentParser {
		parseArguments as private parseArgumentsDefault;
	}

	private const MODE_LINE = 0;
	private const MODE_PATH = 1;
	private const MODE_SOLID_PATH = 2;

	public function getCompletionOverloads(Session $session): array
	{
		$overloads = CommandCompletion::build($this->flagOrder, $this->getKnownFlags($session));
		$overloads[] = new CommandOverload(false, [
			CommandCompletion::choice("mode", ["find", "search", "solid", "no-diagonal", "find-direct", "find-line"]),
			...$overloads[0]->getParameters()
		]);
		return $overloads;
	}

	public function __construct()
	{
		parent::__construct("/line", [KnownPermissions::PERMISSION_EDIT, KnownPermissions::PERMISSION_GENERATE]);
		$this->flagOrder = ["x" => true, "y" => true, "z" => true, "block" => false];
	}

	/**
	 * @param Session               $session
	 * @param CommandFlagCollection $flags
	 */
	public function process(Session $session, CommandFlagCollection $flags): void
	{
		$target = BlockVector::fromVector(ArgumentParser::parseCoordinates($session, $flags->getStringFlag("x"), $flags->getStringFlag("y"), $flags->getStringFlag("z")));

		switch ($flags->getIntFlag("mode")) {
			case self::MODE_LINE:
				$session->runSettingTask(new SetTask(new LinearSelection($session->asPlayer()->getWorld()->getFolderName(), BlockVector::fromVector($session->asPlayer()->getPosition()), $target), $flags->getStaticBlockFlag("block")));
				break;
			case self::MODE_PATH:
				$session->runSettingTask(new PathfindingTask($session->asPlayer()->getWorld()->getFolderName(), BlockVector::fromVector($session->asPlayer()->getPosition()), $target, true, $flags->getStaticBlockFlag("block")));
				break;
			case self::MODE_SOLID_PATH:
				$session->runSettingTask(new PathfindingTask($session->asPlayer()->getWorld()->getFolderName(), BlockVector::fromVector($session->asPlayer()->getPosition()), $target, false, $flags->getStaticBlockFlag("block")));
				break;
			default:
				throw new InvalidArgumentException("Invalid line mode");
		}
	}

	/**
	 * @param Session $session
	 * @return CommandFlag[]
	 */
	public function getKnownFlags(Session $session): array
	{
		//TODO: Turn these into integers (handle special cases like ~ and ^ while parsing flags)
		return [
			"x" => new StringCommandFlag("x"),
			"y" => new StringCommandFlag("y"),
			"z" => new StringCommandFlag("z"),
			"block" => BlockCommandFlag::default(StaticBlock::from(VanillaBlocks::CONCRETE()->setColor(DyeColor::RED())), "block"),
			"pathfind" => IntegerCommandFlag::with(self::MODE_PATH, "mode", ["find", "search"], "f"),
			"find-line" => IntegerCommandFlag::with(self::MODE_SOLID_PATH, "mode", ["solid", "no-diagonal", "find-direct"], "s"),
		];
	}

	/**
	 * @param CommandFlagCollection $flags
	 * @param Session               $session
	 * @param string[]              $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		$mode = strtolower($args[0] ?? "");
		if (in_array($mode, ["find", "search", "solid", "no-diagonal", "find-direct", "find-line"], true)) {
			if (!$flags->hasFlag("mode")) {
				yield IntegerCommandFlag::with(match ($mode) {
					"find", "search" => self::MODE_PATH,
					"solid", "no-diagonal", "find-direct", "find-line" => self::MODE_SOLID_PATH
				}, "mode");
			}
			array_shift($args);
		} else if (!$flags->hasFlag("mode")) {
			yield IntegerCommandFlag::with(self::MODE_LINE, "mode");
		}
		yield from $this->parseArgumentsDefault($flags, $session, $args);
	}
}
