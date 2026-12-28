<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\selection;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\exception\PatternParseException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\pattern\BlockMask;
use platz1de\EasyEdit\pattern\parser\ParseError;
use platz1de\EasyEdit\pattern\parser\PatternParser;
use platz1de\EasyEdit\session\Session;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\data\bedrock\block\convert\UnsupportedBlockStateException;

class MaskCommand extends EasyEditCommand
{
	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([
			[CommandCompletion::choice("action", ["clear"])],
			[CommandParameter::standard("block", AvailableCommandsPacket::ARG_TYPE_STRING, 0, true)]
		], []);
	}

	public function __construct()
	{
		parent::__construct("/mask", [KnownPermissions::PERMISSION_EDIT]);
	}

	public function process(Session $session, CommandFlagCollection $flags): void {}

	/** @return CommandFlag[] */
	public function getKnownFlags(Session $session): array
	{
		return [];
	}

	/**
	 * @param string[] $args
	 * @return Generator<CommandFlag>
	 */
	public function parseArguments(CommandFlagCollection $flags, Session $session, array $args): Generator
	{
		if (count($args) > 1) {
			throw new InvalidUsageException();
		}
		if ($args === []) {
			$session->sendMessage("mask-current", ["{mask}" => $session->getMaskDescription() !== "" ? $session->getMaskDescription() : "—"]);
		} elseif ($args[0] === "clear") {
			$session->setMask(null);
			$session->sendMessage("mask-cleared");
		} else {
			$inverted = str_starts_with($args[0], "!");
			$block = $inverted ? substr($args[0], 1) : $args[0];
			if ($block === "") {
				throw new InvalidUsageException();
			}
			try {
				$mask = new BlockMask(PatternParser::getBlockType($block, true), $inverted);
			} catch (ParseError|UnsupportedBlockStateException $error) {
				throw new PatternParseException(new ParseError($error->getMessage()));
			}
			$session->setMask($mask, $args[0]);
			$session->sendMessage("mask-current", ["{mask}" => $args[0]]);
		}
		yield from [];
	}
}
