<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\pattern\functional;

use platz1de\EasyEdit\pattern\Pattern;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\world\ChunkController;
use platz1de\EasyEdit\world\HeightMapCache;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;

/** Places a block above the highest non-replaceable surface in each column. */
class DecorationPattern extends Pattern
{
	public function __construct(private int $state, private int $density, private int $seed)
	{
		parent::__construct([]);
	}

	public function getFor(int $x, int &$y, int $z, ChunkController $iterator, Selection $current): int
	{
		if (crc32("$this->seed:$x:$z") % 100 >= $this->density
			|| $iterator->getBlock($x, $y, $z) >> Block::INTERNAL_STATE_DATA_BITS !== BlockTypeIds::AIR
			|| $iterator->getTile($x, $y, $z) !== null || $y <= $current->getPos1()->y) {
			return -1;
		}
		$ignore = HeightMapCache::getIgnore();
		$ignore[] = BlockTypeIds::AIR;
		if (in_array($iterator->getBlock($x, $y - 1, $z) >> Block::INTERNAL_STATE_DATA_BITS, $ignore, true)) {
			return -1;
		}
		for ($above = $y + 1; $above <= $current->getPos2()->y; ++$above) {
			if (!in_array($iterator->getBlock($x, $above, $z) >> Block::INTERNAL_STATE_DATA_BITS, $ignore, true)) {
				return -1;
			}
		}
		return $this->state;
	}

	public function applySelectionContext(SelectionContext $context): void
	{
		$context->includeWalls()->includeVerticals()->includeFilling();
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		$stream->putInt($this->state);
		$stream->putInt($this->density);
		$stream->putInt($this->seed);
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		$this->state = $stream->getInt();
		$this->density = $stream->getInt();
		$this->seed = $stream->getInt();
	}
}
