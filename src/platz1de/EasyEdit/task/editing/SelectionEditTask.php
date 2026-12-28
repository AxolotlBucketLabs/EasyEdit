<?php

namespace platz1de\EasyEdit\task\editing;

use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\pattern\BlockMask;
use platz1de\EasyEdit\command\exception\WrongSelectionTypeException;
use platz1de\EasyEdit\selection\PolygonSelection;
use platz1de\EasyEdit\result\EditTaskResult;
use platz1de\EasyEdit\selection\BlockListSelection;
use platz1de\EasyEdit\selection\identifier\SelectionIdentifier;
use platz1de\EasyEdit\selection\identifier\SelectionSerializer;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\cubic\ChunkRange;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\task\ExecutableTask;
use platz1de\EasyEdit\thread\EditThread;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;

/**
 * @extends ExecutableTask<EditTaskResult>
 */
abstract class SelectionEditTask extends ExecutableTask implements ChunkedTask
{
	protected SelectionContext $context;
	protected BlockListSelection $undo;
	protected EditTaskHandler $handler;
	protected ?BlockMask $mask = null;

	public function setSessionMask(BlockMask $mask): void
	{
		$this->mask = $mask;
	}

	/**
	 * @param SelectionIdentifier   $selection
	 * @param SelectionContext|null $context
	 */
	public function __construct(private SelectionIdentifier $selection, ?SelectionContext $context = null)
	{
		if ($selection instanceof PolygonSelection
			&& !$this instanceof SetTask && !$this instanceof CopyTask && !$this instanceof CutTask && !$this instanceof BiomeTask) {
			throw new WrongSelectionTypeException(PolygonSelection::class, "cuboid");
		}
		$this->context = $context ?? SelectionContext::full();
		parent::__construct();
	}

	/**
	 * @return EditTaskResult
	 */
	protected function executeInternal(): EditTaskResult
	{
		$handler = $this->getChunkHandler();
		EasyEdit::getEnv()->initChunkHandler($handler);
		$this->undo = $this->createUndoBlockList();
		$this->handler = new EditTaskHandler($this->getTargetWorld(), $this->undo, $this->mask);
		EasyEdit::getEnv()->executeChunkedTask($this, $handler, $this->handler, $this->getTaskChunks());

		EditThread::getInstance()->debug("Task " . $this->getTaskName() . ":" . $this->getTaskId() . " was executed successful, changing " . $this->handler->getChangedBlockCount() . " blocks (" . $this->handler->getReadBlockCount() . " read, " . $this->handler->getWrittenBlockCount() . " written)");
		return $this->toTaskResult();
	}

	protected function toTaskResult(): EditTaskResult
	{
		return new EditTaskResult($this->handler->getChangedBlockCount(), $this->undo);
	}

	public function attemptRecovery(): EditTaskResult
	{
		return $this->toTaskResult();
	}

	/**
	 * @return BlockListSelection
	 */
	abstract public function createUndoBlockList(): BlockListSelection;

	public function canExecuteOnMainThread(): bool
	{
		return $this->getChunkHandler()->checkLoaded($this->getSelection());
	}

	/** @return array<array-key, int>|ChunkRange */
	protected function getTaskChunks(): array|ChunkRange
	{
		if ($this->getChunkHandler() instanceof SingleChunkHandler) {
			return $this->getSelection()->iterateNeededChunks();
		}
		return $this->sortChunks($this->getSelection()->getNeededChunks());
	}

	/**
	 * This method may only shuffle the chunks, not add or remove any (otherwise stuff will break, beware!)
	 * @param int[] $chunks
	 * @return int[]
	 */
	protected function sortChunks(array $chunks): array
	{
		return $chunks;
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		$stream->putString(SelectionSerializer::fastSerialize($this->selection));
		$stream->putString($this->context->fastSerialize());
		$stream->putBool($this->mask !== null);
		if ($this->mask !== null) {
			$stream->putString($this->mask->serialize());
		}
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		$this->selection = SelectionSerializer::fastDeserialize($stream->getString());
		$this->context = SelectionContext::fastDeserialize($stream->getString());
		$this->mask = $stream->getBool() ? BlockMask::deserialize($stream->getString()) : null;
	}

	/**
	 * @return Selection
	 */
	public function getSelection(): Selection
	{
		return $this->selection->asSelection();
	}

	/**
	 * @return GroupedChunkHandler
	 */
	protected function getChunkHandler(): GroupedChunkHandler
	{
		return new SingleChunkHandler($this->getTargetWorld());
	}

	/**
	 * @return string
	 */
	public function getTargetWorld(): string
	{
		return $this->selection->asSelection()->getWorldName();
	}
}
