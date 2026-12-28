<?php

namespace platz1de\EasyEdit\task\editing;

use Generator;
use InvalidArgumentException;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\selection\BlockListSelection;
use platz1de\EasyEdit\selection\constructor\RawShapeConstructor;
use platz1de\EasyEdit\selection\constructor\ShapeConstructor;
use platz1de\EasyEdit\selection\DynamicBlockListSelection;
use platz1de\EasyEdit\selection\identifier\BlockListSelectionIdentifier;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\task\EditThreadExclusive;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\utils\TileUtils;
use platz1de\EasyEdit\world\HeightMapCache;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\tile\Tile;

class DynamicPasteTask extends SelectionEditTask
{
	use EditThreadExclusive;

	public const MODE_REPLACE_ALL = 0; //Replace everything with the selection
	public const MODE_REPLACE_AIR = 1; //Replace air with the selection
	public const MODE_ONLY_SOLID = 2; //Only paste solid blocks
	public const MODE_REPLACE_SOLID = 3; //Replace solid blocks with solid blocks from the selection

	private DynamicBlockListSelection $cache;

	/**
	 * @param string                       $world
	 * @param BlockListSelectionIdentifier $selection
	 * @param OffGridBlockVector           $position
	 * @param int                          $mode
	 */
	public function __construct(private string $world, BlockListSelectionIdentifier $selection, private OffGridBlockVector $position, private int $mode = self::MODE_REPLACE_ALL)
	{
		parent::__construct($selection);
	}

	/**
	 * @return string
	 */
	public function getTaskName(): string
	{
		return "dynamic_paste";
	}

	/**
	 * @return DynamicBlockListSelection
	 */
	public function getSelection(): DynamicBlockListSelection
	{
		if (!isset($this->cache)) {
			$sel = parent::getSelection();
			if (!$sel instanceof DynamicBlockListSelection) {
				throw new InvalidArgumentException("Selection must be a dynamic block list");
			}
			$sel->setPoint($this->position->offset($sel->getPoint())->diff(OffGridBlockVector::zero()));
			$this->cache = $sel;
		}
		return $this->cache;
	}

	/**
	 * @param EditTaskHandler $handler
	 * @return Generator<ShapeConstructor>
	 */
	public function prepareConstructors(EditTaskHandler $handler): Generator
	{
		$selection = $this->getSelection();
		$place = $selection->getPoint();
		$ox = $place->x;
		$oy = $place->y;
		$oz = $place->z;
		yield from $selection->asShapeConstructors(function (int $x, int $y, int $z) use ($ox, $oy, $oz, $handler, $selection): void {
			$block = $selection->getIterator()->getBlock($x - $ox, $y - $oy, $z - $oz);
			if ($this->canPaste($block, $handler, $x, $y, $z)) {
				$handler->changeBlock($x, $y, $z, $block);
			}
		}, $this->context);
		yield new RawShapeConstructor(function (int $chunk) use ($ox, $oy, $oz, $handler, $selection): void {
			foreach ($selection->getOffsetTiles($chunk) as $tile) {
				$x = $tile->getInt(Tile::TAG_X);
				$y = $tile->getInt(Tile::TAG_Y);
				$z = $tile->getInt(Tile::TAG_Z);
				$block = $selection->getIterator()->getBlock($x, $y, $z);
				if ($this->canPaste($block, $handler, $x + $ox, $y + $oy, $z + $oz)) {
					$handler->addTile(TileUtils::offsetCompound($tile, $ox, $oy, $oz));
				}
			}
		}, false);
	}

	private function canPaste(int $block, EditTaskHandler $handler, int $x, int $y, int $z): bool
	{
		if ($block === 0) {
			return false;
		}
		if ($this->mode === self::MODE_REPLACE_ALL) {
			return true;
		}
		$ignore = HeightMapCache::getIgnore();
		$source = $block >> Block::INTERNAL_STATE_DATA_BITS;
		$destination = $handler->getBlock($x, $y, $z) >> Block::INTERNAL_STATE_DATA_BITS;
		return match ($this->mode) {
			self::MODE_REPLACE_AIR => $source !== BlockTypeIds::AIR && in_array($destination, $ignore, true),
			self::MODE_ONLY_SOLID => !in_array($source, $ignore, true) || $source !== BlockTypeIds::AIR && $destination === BlockTypeIds::AIR,
			self::MODE_REPLACE_SOLID => !in_array($source, $ignore, true) && !in_array($destination, $ignore, true),
			default => throw new InvalidArgumentException("Invalid mode $this->mode"),
		};
	}

	/**
	 * @return BlockListSelection
	 */
	public function createUndoBlockList(): BlockListSelection
	{
		return new StaticBlockListSelection($this->getTargetWorld(), $this->getSelection()->getPos1()->offset($this->getSelection()->getPoint()), $this->getSelection()->getPos2()->offset($this->getSelection()->getPoint()), false);
	}

	public function getTargetWorld(): string
	{
		return $this->world;
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		parent::putData($stream);
		$stream->putInt($this->mode);
		$stream->putString($this->world);
		$stream->putBlockVector($this->position);
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		parent::parseData($stream);
		$this->mode = $stream->getInt();
		$this->world = $stream->getString();
		$this->position = $stream->getOffGridBlockVector();
	}
}
