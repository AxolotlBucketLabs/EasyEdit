<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\brush;

use Generator;
use platz1de\EasyEdit\brush\DrawSettings;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;

class DrawCommand extends EasyEditCommand
{
	private const SHAPES = ["cube", "sphere", "cylinder", "hcube", "hsphere", "hcylinder"];

	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([
			[CommandCompletion::choice("action", ["on", "off"])],
			[CommandCompletion::choice("shape", self::SHAPES), CommandParameter::standard("radius", AvailableCommandsPacket::ARG_TYPE_INT, 0, true), CommandCompletion::choice("hollow", ["true", "false"], true)]
		], []);
	}

	public function __construct()
	{
		parent::__construct("/draw", [KnownPermissions::PERMISSION_BRUSH, KnownPermissions::PERMISSION_EDIT]);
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
			|| !$this->testPermission($session->asPlayer(), KnownPermissions::PERMISSION_BRUSH)) {
			return;
		}
		$shape = strtolower($args[0] ?? "");
		if ($shape === "off" && count($args) === 1) {
			$session->setDrawEnabled(false);
		} elseif ($shape === "on" && count($args) === 1) {
			if (!$session->setDrawEnabled(true)) {
				throw new InvalidUsageException();
			}
		} else {
			if (!in_array($shape, self::SHAPES, true)
				|| count($args) > 3 || isset($args[1]) && !ctype_digit($args[1])
				|| isset($args[2]) && !in_array($args[2], ["true", "false"], true)) {
				throw new InvalidUsageException();
			}
			$radius = isset($args[1]) ? (int) $args[1] : 1;
			if ($radius < 1 || $radius > 10) {
				throw new InvalidUsageException();
			}
			$session->setDrawSettings(new DrawSettings($shape, $radius, ($args[2] ?? "false") === "true"));
		}
		$session->sendMessage("draw-updated");
		yield from [];
	}
}
