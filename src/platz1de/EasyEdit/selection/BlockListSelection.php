<?php

namespace platz1de\EasyEdit\selection;

use Generator;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\identifier\BlockListSelectionIdentifier;
use platz1de\EasyEdit\selection\identifier\StoredSelectionIdentifier;
use platz1de\EasyEdit\thread\modules\StorageModule;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use pocketmine\block\tile\Tile;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

abstract class BlockListSelection extends Selection implements BlockListSelectionIdentifier
{
	/**
	 * @var CompoundTag[]
	 */
	private array $tiles = [];
	private ?BiomeChanges $biomes = null;

	public function addBiome(int $x, int $y, int $z, int $biome): void
	{
		($this->biomes ??= new BiomeChanges())->add($x, $y, $z, $biome);
	}

	public function getBiomes(): ?BiomeChanges
	{
		return $this->biomes;
	}

	/**
	 * @param int  $x
	 * @param int  $y
	 * @param int  $z
	 * @param int  $id
	 * @param bool $overwrite
	 */
	abstract public function addBlock(int $x, int $y, int $z, int $id, bool $overwrite = true): void;

	/**
	 * @param CompoundTag|null $tile
	 */
	public function addTile(?CompoundTag $tile): void
	{
		if ($tile !== null) {
			$this->tiles[World::blockHash($tile->getInt(Tile::TAG_X), $tile->getInt(Tile::TAG_Y), $tile->getInt(Tile::TAG_Z))] = $tile;
		}
	}

	/**
	 * @param BlockVector $min
	 * @param BlockVector $max
	 * @return Generator<CompoundTag>
	 */
	public function getTiles(BlockVector $min, BlockVector $max): Generator
	{
		foreach ($this->tiles as $hash => $tile) {
			World::getBlockXYZ($hash, $x, $y, $z);
			if ($x >= $min->x && $y >= $min->y && $z >= $min->z && $x <= $max->x && $y <= $max->y && $z <= $max->z) {
				yield $tile;
			}
		}
	}

	abstract public function getBlockCount(): int;

	public function toIdentifier(): StoredSelectionIdentifier
	{
		return StorageModule::store($this);
	}

	/**
	 * @param ExtendedBinaryStream $stream
	 */
	public function putData(ExtendedBinaryStream $stream): void
	{
		parent::putData($stream);
		$stream->putCompounds($this->tiles);
		($this->biomes ?? new BiomeChanges())->putData($stream);
	}

	/**
	 * @param ExtendedBinaryStream $stream
	 */
	public function parseData(ExtendedBinaryStream $stream): void
	{
		parent::parseData($stream);
		$this->tiles = $stream->getCompounds();
		$this->biomes = BiomeChanges::readFrom($stream);
	}

	public function free(): void
	{
		$this->tiles = [];
		$this->biomes = null;
	}

	abstract public function createSafeClone(): BlockListSelection;

	public function containsData(): bool
	{
		return count($this->tiles) > 0 || ($this->biomes?->count() ?? 0) > 0;
	}
}
