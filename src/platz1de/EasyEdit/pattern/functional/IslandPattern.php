<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\pattern\functional;

use platz1de\EasyEdit\pattern\Pattern;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\world\ChunkController;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;

/** A tapered island which only replaces air and water. */
class IslandPattern extends Pattern
{
	public function __construct(
		private int $x, private int $y, private int $z, private int $radius, private int $depth,
		private int $seed, private int $grass, private int $dirt, private int $stone
	) {
		parent::__construct([]);
	}

	public function getFor(int $x, int &$y, int $z, ChunkController $iterator, Selection $current): int
	{
		$layer = $this->y - $y;
		if ($layer < 0 || $layer > $this->depth) {
			return -1;
		}
		$radius = $this->radius * ($this->depth - $layer + 1) / ($this->depth + 1);
		$roughness = (crc32("$this->seed:$x:$z") % 100) / 100;
		if (($x - $this->x) ** 2 + ($z - $this->z) ** 2 > ($radius - $roughness) ** 2) {
			return -1;
		}
		$type = $iterator->getBlock($x, $y, $z) >> Block::INTERNAL_STATE_DATA_BITS;
		if (($type !== BlockTypeIds::AIR && $type !== BlockTypeIds::WATER) || $iterator->getTile($x, $y, $z) !== null) {
			return -1;
		}
		return $layer === 0 ? $this->grass : ($layer <= 2 ? $this->dirt : $this->stone);
	}

	public function applySelectionContext(SelectionContext $context): void
	{
		$context->includeWalls()->includeVerticals()->includeFilling();
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		foreach ([$this->x, $this->y, $this->z, $this->radius, $this->depth, $this->seed, $this->grass, $this->dirt, $this->stone] as $value) {
			$stream->putInt($value);
		}
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		$this->x = $stream->getInt();
		$this->y = $stream->getInt();
		$this->z = $stream->getInt();
		$this->radius = $stream->getInt();
		$this->depth = $stream->getInt();
		$this->seed = $stream->getInt();
		$this->grass = $stream->getInt();
		$this->dirt = $stream->getInt();
		$this->stone = $stream->getInt();
	}
}
