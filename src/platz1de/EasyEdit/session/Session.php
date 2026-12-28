<?php

namespace platz1de\EasyEdit\session;

use BadMethodCallException;
use platz1de\EasyEdit\brush\DrawSettings;
use platz1de\EasyEdit\command\exception\NoClipboardException;
use platz1de\EasyEdit\command\exception\MaskUnsupportedException;
use platz1de\EasyEdit\command\exception\NoSelectionException;
use platz1de\EasyEdit\command\exception\WrongSelectionTypeException;
use platz1de\EasyEdit\handler\EditHandler;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\BlockMask;
use platz1de\EasyEdit\result\EditTaskResult;
use platz1de\EasyEdit\result\TaskResult;
use platz1de\EasyEdit\result\TaskResultPromise;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\PolygonSelection;
use platz1de\EasyEdit\selection\identifier\BlockListSelectionIdentifier;
use platz1de\EasyEdit\selection\identifier\StoredSelectionIdentifier;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\task\editing\StaticPasteTask;
use platz1de\EasyEdit\task\editing\SelectionEditTask;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\task\editing\CopyTask;
use platz1de\EasyEdit\task\editing\CutTask;
use platz1de\EasyEdit\task\editing\DynamicPasteTask;
use platz1de\EasyEdit\task\editing\BiomeTask;
use platz1de\EasyEdit\task\expanding\ExpandingTask;
use platz1de\EasyEdit\task\ExecutableTask;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use platz1de\EasyEdit\utils\ConfigManager;
use platz1de\EasyEdit\utils\MessageComponent;
use platz1de\EasyEdit\utils\MessageCompound;
use platz1de\EasyEdit\utils\Messages;
use platz1de\EasyEdit\utils\MixedUtils;
use platz1de\EasyEdit\world\clientblock\ClientSideBlockManager;
use platz1de\EasyEdit\world\clientblock\StructureBlockOutline;
use platz1de\EasyEdit\world\clientblock\PolygonOutline;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\Position;
use InvalidArgumentException;
use SplStack;

class Session
{
	/**
	 * @var SplStack<StoredSelectionIdentifier>
	 */
	private SplStack $past;
	/**
	 * @var SplStack<StoredSelectionIdentifier>
	 */
	private SplStack $future;
	private StoredSelectionIdentifier $clipboard;
	private Selection $selection;
	private string $selectionMode = "cuboid";
	private ?BlockMask $mask = null;
	private string $maskDescription = "";
	private ?DrawSettings $drawSettings = null;
	private bool $drawEnabled = false;
	private int $highlight = -1;

	public function __construct(private SessionIdentifier $id)
	{
		if (!$id->isPlayer()) {
			throw new BadMethodCallException("Session can only be created for players, plugins or internal use should use tasks directly");
		}
		$this->past = new SplStack();
		$this->future = new SplStack();
		$this->clipboard = StoredSelectionIdentifier::invalid();
	}

	/**
	 * @return SessionIdentifier
	 */
	public function getIdentifier(): SessionIdentifier
	{
		return $this->id;
	}

	/**
	 * @return string
	 */
	public function getPlayer(): string
	{
		return $this->id->getName();
	}

	/**
	 * @return Player
	 */
	public function asPlayer(): Player
	{
		$player = Server::getInstance()->getPlayerExact($this->getPlayer());
		if ($player === null) {
			throw new BadMethodCallException("Player is not online");
		}
		return $player;
	}

	/**
	 * @template T of TaskResult
	 * @param ExecutableTask<T> $task
	 * @param bool $applyMask Whether to apply the session mask to a world edit
	 * @return TaskResultPromise<T>
	 */
	public function runTask(ExecutableTask $task, bool $applyMask = true): TaskResultPromise
	{
		if ($applyMask && $this->mask !== null && $task instanceof ExpandingTask) {
			throw new MaskUnsupportedException();
		}
		if ($applyMask && $this->mask !== null && $task instanceof SelectionEditTask) {
			if (!$task instanceof SetTask && !$task instanceof CopyTask && !$task instanceof CutTask
				&& !$task instanceof DynamicPasteTask && !$task instanceof BiomeTask) {
				throw new MaskUnsupportedException();
			}
			$task->setSessionMask($this->mask);
		}
		EditHandler::affiliateTask($this, $task->getTaskId());
		return $task->storeSelections()->writeInPlace()->run()
			->onCancel(function (SessionIdentifier $reason) {
				if ($reason->getName() !== $this->getPlayer()) {
					$this->sendMessage("task-cancelled-self");
				}
			})
			->onFail(fn(string $message) => $this->sendMessage("task-crash", ["{message}" => $message]));
	}

	/**
	 * @param ExecutableTask<EditTaskResult> $task
	 */
	public function runSettingTask(ExecutableTask $task): void
	{
		$this->runEditTask("blocks-set", $task);
	}

	/**
	 * @param string                         $message
	 * @param ExecutableTask<EditTaskResult> $task
	 */
	public function runEditTask(string $message, ExecutableTask $task): void
	{
		$this->runTask($task)
			->onSuccess(function (EditTaskResult $result) use ($message) {
				$this->sendMessage($message, ["{time}" => $result->getFormattedTime(), "{changed}" => MixedUtils::humanReadable($result->getAffected())]);
			})
			//History is still saved on crashes and cancellations, partial edits have to stay undoable
			->then(fn(EditTaskResult $result) => $this->addToHistory($result->getSelection()));
	}

	/**
	 * @param BlockListSelectionIdentifier $id
	 * @param bool $clearFuture Whether a new edit invalidates the redo stack
	 */
	public function addToHistory(BlockListSelectionIdentifier $id, bool $clearFuture = true): void
	{
		$id = $id->toIdentifier();
		if (!$id->isValid()) {
			return;
		}
		if ($id->getWorldName() !== null && Server::getInstance()->getWorldManager()->getWorldByName($id->getWorldName()) === null) {
			CleanStorageTask::from([$id]);
			return;
		}
		$this->past->unshift($id);

		if (ConfigManager::getHistoryDepth() !== -1) {
			if ($this->past->count() > ConfigManager::getHistoryDepth()) {
				CleanStorageTask::from([$this->past->pop()]);
			}
		}

		if ($clearFuture && !$this->future->isEmpty()) {
			CleanStorageTask::from(iterator_to_array($this->future, false));
			$this->future = new SplStack();
		}
	}

	/**
	 * @param BlockListSelectionIdentifier $id
	 */
	public function addToFuture(BlockListSelectionIdentifier $id): void
	{
		$id = $id->toIdentifier();
		if (!$id->isValid()) {
			return;
		}
		$this->future->unshift($id);
	}

	/**
	 * @return bool
	 */
	public function canUndo(): bool
	{
		return !$this->past->isEmpty();
	}

	/**
	 * @return bool
	 */
	public function canRedo(): bool
	{
		return !$this->future->isEmpty();
	}

	/**
	 * @param Session $executor
	 */
	public function undoStep(Session $executor): void
	{
		if ($this->canUndo()) {
			$executor->runTask(new StaticPasteTask($this->past->shift()->markForDeletion()), false)
				->onSuccess(function (EditTaskResult $result): void {
					$this->sendMessage("blocks-pasted", ["{time}" => $result->getFormattedTime(), "{changed}" => MixedUtils::humanReadable($result->getAffected())]);
				})
				->then(fn(EditTaskResult $result) => $this->addToFuture($result->getSelection()));
		}
	}

	/**
	 * @param Session $executor
	 */
	public function redoStep(Session $executor): void
	{
		if ($this->canRedo()) {
			$executor->runTask(new StaticPasteTask($this->future->shift()->markForDeletion()), false)
				->onSuccess(function (EditTaskResult $result): void {
					$this->sendMessage("blocks-pasted", ["{time}" => $result->getFormattedTime(), "{changed}" => MixedUtils::humanReadable($result->getAffected())]);
				})
				->then(fn(EditTaskResult $result) => $this->addToHistory($result->getSelection(), false));
		}
	}

	/**
	 * @return StoredSelectionIdentifier
	 */
	public function getClipboard(): StoredSelectionIdentifier
	{
		if (!$this->clipboard->isValid()) {
			throw new NoClipboardException();
		}
		return $this->clipboard;
	}

	public function clearClipboard(): void
	{
		if ($this->clipboard->isValid()) {
			CleanStorageTask::from([$this->clipboard]);
			$this->clipboard = StoredSelectionIdentifier::invalid();
		}
	}

	public function setMask(?BlockMask $mask, string $description = ""): void
	{
		$this->mask = $mask;
		$this->maskDescription = $description;
	}

	public function getMaskDescription(): string
	{
		return $this->maskDescription;
	}

	public function setDrawSettings(DrawSettings $settings): void
	{
		$this->drawSettings = $settings;
		$this->drawEnabled = true;
	}

	public function setDrawEnabled(bool $enabled): bool
	{
		if ($enabled && $this->drawSettings === null) {
			return false;
		}
		$this->drawEnabled = $enabled;
		return true;
	}

	public function getDrawSettings(): ?DrawSettings
	{
		return $this->drawEnabled ? $this->drawSettings : null;
	}

	/**
	 * @param BlockListSelectionIdentifier $id
	 */
	public function setClipboard(BlockListSelectionIdentifier $id): void
	{
		$id = $id->toIdentifier();
		if (!$id->isValid()) {
			return;
		}
		if ($id->getWorldName() !== null && Server::getInstance()->getWorldManager()->getWorldByName($id->getWorldName()) === null) {
			CleanStorageTask::from([$id]);
			return;
		}
		if ($this->clipboard->isValid()) {
			CleanStorageTask::from([$this->clipboard]);
		}
		$this->clipboard = $id;
	}

	/** Release selections and history belonging to an unloaded world. */
	public function clearWorld(string $world): void
	{
		$discard = [];
		foreach (['past', 'future'] as $property) {
			$stack = $this->$property;
			for ($i = $stack->count() - 1; $i >= 0; --$i) {
				$id = $stack->offsetGet($i);
				if ($id->getWorldName() === $world) {
					$discard[] = $id;
					$stack->offsetUnset($i);
				}
			}
		}
		if ($this->clipboard->isValid() && $this->clipboard->getWorldName() === $world) {
			$discard[] = $this->clipboard;
			$this->clipboard = StoredSelectionIdentifier::invalid();
		}
		if (isset($this->selection) && $this->selection->getWorldName() === $world) {
			unset($this->selection);
			$this->updateSelectionHighlight();
		}
		if ($discard !== []) {
			CleanStorageTask::from($discard);
		}
	}

	/**
	 * @return Selection
	 */
	public function getSelection(): Selection
	{
		if (!isset($this->selection) || !$this->selection->isValid()) {
			throw new NoSelectionException();
		}
		return $this->selection;
	}

	/**
	 * @return Cube
	 */
	public function getCube(): Cube
	{
		$selection = $this->getSelection();
		if (!$selection instanceof Cube) {
			throw new WrongSelectionTypeException(get_class($selection), Cube::class);
		}
		return $selection;
	}

	/**
	 * @param Position $position
	 */
	public function selectPos1(Position $position): void
	{
		$this->selectPos($position, 1);
	}

	/**
	 * @param Position $position
	 */
	public function selectPos2(Position $position): void
	{
		$this->selectPos($position, 2);
	}

	public function selectCuboid(string $world, BlockVector $min, BlockVector $max): void
	{
		$this->selectionMode = "cuboid";
		$this->selection = new Cube($world, $min, $max);
		$this->updateSelectionHighlight();
		foreach ([1 => $this->selection->getPos1(), 2 => $this->selection->getPos2()] as $number => $position) {
			$this->sendMessage("selected-pos$number", ["{x}" => (string) $position->x, "{y}" => (string) $position->y, "{z}" => (string) $position->z]);
		}
	}

	/**
	 * @param Position $position
	 * @param int      $number
	 */
	public function selectPos(Position $position, int $number): void
	{
		$this->createSelectionInWorld($position->getWorld()->getFolderName());
		$point = BlockVector::fromVector($position);
		try {
			if ($this->selectionMode === "extend" && $number === 1) {
				$this->selection = new Cube($position->getWorld()->getFolderName(), $point, $point);
			} elseif ($this->selectionMode === "extend" && $this->selection->isValid()) {
				$this->selection = new Cube($position->getWorld()->getFolderName(),
					BlockVector::minComponents($this->selection->getPos1(), $point),
					BlockVector::maxComponents($this->selection->getPos2(), $point));
			} else {
				$this->selection->setPos($point, $number);
			}
		} catch (InvalidArgumentException) {
			$this->sendMessage("polygon-invalid");
			return;
		}
		$this->updateSelectionHighlight();

		if ($this->selection instanceof PolygonSelection) {
			$this->sendMessage("polygon-vertex", ["{count}" => (string) count($this->selection->getColumns()), "{x}" => (string) $point->x, "{y}" => (string) $point->y, "{z}" => (string) $point->z]);
			return;
		}
		$this->sendMessage("selected-pos$number", ["{x}" => (string) $position->getFloorX(), "{y}" => (string) $position->getFloorY(), "{z}" => (string) $position->getFloorZ()]);
	}

	public function setSelectionMode(string $mode): void
	{
		if (!in_array($mode, ["cuboid", "extend", "poly"], true)) {
			throw new InvalidArgumentException("Unknown selection mode");
		}
		if ($mode !== $this->selectionMode) {
			$this->selectionMode = $mode;
			unset($this->selection);
			$this->updateSelectionHighlight();
		}
	}

	public function deselect(): void
	{
		unset($this->selection);
		$this->updateSelectionHighlight();

		$this->sendMessage("deselected");
	}

	/**
	 * @param string $world
	 */
	private function createSelectionInWorld(string $world): void
	{
		if (isset($this->selection) && $this->selection->getWorldName() === $world
			&& ($this->selectionMode === "poly" ? $this->selection instanceof PolygonSelection : $this->selection instanceof Cube)) {
			return;
		}

		$this->selection = $this->selectionMode === "poly" ? new PolygonSelection($world, null, null) : new Cube($world, null, null);
	}

	public function updateSelectionHighlight(): void
	{
		if ($this->highlight !== -1) {
			ClientSideBlockManager::unregisterBlock($this->getPlayer(), $this->highlight);
		}
		$this->highlight = -1;

		if (isset($this->selection) && $this->selection instanceof Cube && $this->selection->isValid()) {
			$this->highlight = ClientSideBlockManager::registerBlock($this->getPlayer(), new StructureBlockOutline($this->selection->getWorldName(), $this->selection->getPos1(), $this->selection->getPos2()));
		} elseif (isset($this->selection) && $this->selection instanceof PolygonSelection && $this->selection->isValid()) {
			$this->highlight = ClientSideBlockManager::registerBlock($this->getPlayer(), new PolygonOutline($this->selection));
		}
	}

	/**
	 * @param string                                        $key
	 * @param string[]|MessageComponent[]|MessageCompound[] $arguments
	 * @return void
	 */
	public function sendMessage(string $key, array $arguments = []): void
	{
		Messages::send($this->getPlayer(), new MessageComponent($key, $arguments));
	}
}
