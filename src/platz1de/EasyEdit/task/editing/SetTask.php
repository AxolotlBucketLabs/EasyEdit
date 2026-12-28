<?php

namespace platz1de\EasyEdit\task\editing;

use Generator;
use platz1de\EasyEdit\pattern\functional\GravityPattern;
use platz1de\EasyEdit\pattern\Pattern;
use platz1de\EasyEdit\pattern\PatternWrapper;
use platz1de\EasyEdit\selection\BinaryBlockListStream;
use platz1de\EasyEdit\selection\BlockListSelection;
use platz1de\EasyEdit\selection\constructor\ShapeConstructor;
use platz1de\EasyEdit\selection\LinearSelection;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\selection\cubic\ChunkRange;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\selection\VerticalStaticBlockListSelection;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\world\HeightMapCache;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;

class SetTask extends SelectionEditTask
{
	protected Pattern $pattern;

	/**
	 * @param Selection             $selection
	 * @param Pattern               $pattern
	 * @param SelectionContext|null $context
	 */
	public function __construct(Selection $selection, Pattern $pattern, ?SelectionContext $context = null)
	{
		$pattern = PatternWrapper::wrap([$pattern]);
		$this->pattern = $pattern;
		if ($context === null) {
			$context = $pattern->getSelectionContext();
		}
		parent::__construct($selection, $context);
	}

	public function calculateEffectiveComplexity(): int
	{
		$min = $this->getSelection()->getPos1();
		$max = $this->getSelection()->getPos2();
		$volume = (float) (abs($max->x - $min->x) + 1) * (abs($max->y - $min->y) + 1) * (abs($max->z - $min->z) + 1) * 2;
		return $volume >= (float) PHP_INT_MAX ? PHP_INT_MAX : (int) $volume;
	}

	/** @return array<array-key, int>|ChunkRange */
	protected function getTaskChunks(): array|ChunkRange
	{
		return $this->getSelection()->iterateNeededChunks();
	}

	/**
	 * @return string
	 */
	public function getTaskName(): string
	{
		return "set";
	}

	/**
	 * @param EditTaskHandler $handler
	 * @return Generator<ShapeConstructor>
	 */
	public function prepareConstructors(EditTaskHandler $handler): Generator
	{
		$selection = $this->getSelection();
		$pattern = $this->pattern;
		$updateHeightMap = $pattern->contains(GravityPattern::class);
		yield from $selection->asShapeConstructors(function (int $x, int $y, int $z) use ($updateHeightMap, $pattern, $selection, $handler): void {
			$block = $pattern->getFor($x, $y, $z, $handler->getOrigin(), $selection);
			if ($block !== -1) {
				$handler->changeBlock($x, $y, $z, $block);
				if ($updateHeightMap) {
					HeightMapCache::setBlockAt($x, $y, $z, $block >> Block::INTERNAL_STATE_DATA_BITS === BlockTypeIds::AIR);
				}
			}
		}, $this->context);
	}

	/**
	 * @return BlockListSelection
	 */
	public function createUndoBlockList(): BlockListSelection
	{
		if ($this->getSelection() instanceof LinearSelection) {
			return new BinaryBlockListStream($this->getTargetWorld());
		}
		if ($this->pattern->contains(GravityPattern::class)) {
			return new VerticalStaticBlockListSelection($this->getTargetWorld(), $this->getSelection()->getPos1(), $this->getSelection()->getPos2(), false);
		}
		return new StaticBlockListSelection($this->getTargetWorld(), $this->getSelection()->getPos1(), $this->getSelection()->getPos2(), false);
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		parent::putData($stream);
		$stream->putString($this->pattern->fastSerialize());
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		parent::parseData($stream);
		$this->pattern = Pattern::fastDeserialize($stream->getString());
	}
}
