<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\clipboard;

use Generator;
use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\result\EditTaskResult;
use platz1de\EasyEdit\result\SelectionManipulationResult;
use platz1de\EasyEdit\schematic\SchematicFileAdapter;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\CopyTask;
use platz1de\EasyEdit\task\editing\DynamicPasteTask;
use platz1de\EasyEdit\task\schematic\SchematicLoadTask;
use platz1de\EasyEdit\task\schematic\SchematicSaveTask;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use pocketmine\Server;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;

class SchematicCommand extends EasyEditCommand
{
	private const NAMED_ACTIONS = ["load", "create", "paste"];
	private const SIMPLE_ACTIONS = ["list", "unload"];

	public function getCompletionOverloads(Session $session): array
	{
		return CommandCompletion::withPositionals([
			[CommandCompletion::choice("action", self::SIMPLE_ACTIONS)],
			[CommandCompletion::choice("action", self::NAMED_ACTIONS), CommandParameter::standard("schematic", AvailableCommandsPacket::ARG_TYPE_STRING)]
		], []);
	}

	public function __construct()
	{
		parent::__construct("/schem", [KnownPermissions::PERMISSION_CLIPBOARD], ["/schematic", "/schematics"]);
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
		$action = strtolower($args[0] ?? "");
		if (!in_array($action, self::SIMPLE_ACTIONS, true) && !in_array($action, self::NAMED_ACTIONS, true)
			|| count($args) !== (in_array($action, self::SIMPLE_ACTIONS, true) ? 1 : 2)) {
			throw new InvalidUsageException();
		}
		$player = $session->asPlayer();
		if ($action === "unload") {
			$session->clearClipboard();
			$session->sendMessage("clipboard-cleared");
			return;
		}
		if ($action === "create") {
			if (!$this->testPermission($player, KnownPermissions::PERMISSION_WRITEDISK)) {
				return;
			}
			$path = SchematicFileAdapter::resolveName($args[1], true);
			if ($path === null || is_file($path) || $session->getMaskDescription() !== "") {
				throw new InvalidUsageException();
			}
			$selection = $session->getCube();
			$session->runTask(new CopyTask($selection, $selection->getPos1()->offGrid()))
				->onSuccess(function (EditTaskResult $copy) use ($session, $path, $args): void {
					$id = $copy->getSelection()->toIdentifier();
					$session->runTask(new SchematicSaveTask($id, $path))
						->onSuccess(fn(SelectionManipulationResult $result) => $session->sendMessage("schematic-created", [
							"{time}" => $result->getFormattedTime(), "{changed}" => (string) $result->getChanged(), "{name}" => $args[1]
						]))
						->then(fn() => CleanStorageTask::from([$id]));
				});
			return;
		}
		if (!$this->testPermission($player, KnownPermissions::PERMISSION_READDISK)) {
			return;
		}
		if ($action === "list") {
			$session->sendMessage("schematic-list", ["{names}" => implode(", ", SchematicFileAdapter::getSchematicList())]);
			return;
		}
		$path = SchematicFileAdapter::resolveName($args[1]);
		if ($path === null) {
			$session->sendMessage("unknown-schematic", ["{schematic}" => $args[1], "{known}" => implode(", ", SchematicFileAdapter::getSchematicList())]);
			return;
		}
		if ($action === "paste" && !$this->testPermission($player, KnownPermissions::PERMISSION_EDIT)) {
			return;
		}
		$world = $player->getWorld()->getFolderName();
		$position = OffGridBlockVector::fromVector($player->getPosition());
		$session->runTask(new SchematicLoadTask($path))->onSuccess(function (EditTaskResult $loaded) use ($session, $action, $world, $position): void {
			$id = $loaded->getSelection()->toIdentifier();
			$player = Server::getInstance()->getPlayerExact($session->getPlayer());
			if ($player === null || Server::getInstance()->getWorldManager()->getWorldByName($world) === null) {
				CleanStorageTask::from([$id]);
				return;
			}
			if ($action === "load") {
				$session->setClipboard($id);
				$session->sendMessage("blocks-copied", ["{time}" => $loaded->getFormattedTime(), "{changed}" => (string) $loaded->getAffected()]);
				return;
			}
			$session->runTask(new DynamicPasteTask($world, $id, $position))
				->onSuccess(fn(EditTaskResult $result) => $session->sendMessage("blocks-pasted", [
					"{time}" => $result->getFormattedTime(), "{changed}" => (string) $result->getAffected()
				]))
				->then(function (EditTaskResult $result) use ($session, $id): void {
					$session->addToHistory($result->getSelection());
					CleanStorageTask::from([$id]);
				});
		});
		yield from [];
	}
}
