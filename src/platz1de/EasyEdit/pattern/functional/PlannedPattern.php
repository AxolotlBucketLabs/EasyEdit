<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\pattern\functional;

use InvalidArgumentException;
use platz1de\EasyEdit\pattern\Pattern;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\world\ChunkController;

/** A bounded plan which skips cells changed since it was prepared. */
class PlannedPattern extends Pattern
{
	public const MAX_BLOCKS = 4096;

	/** @var array<string, array{int, int}> */
	private array $blocks = [];

	/** @param list<array{int, int, int, int, int}> $entries */
	public function __construct(array $entries)
	{
		parent::__construct([]);
		if (count($entries) > self::MAX_BLOCKS) {
			throw new InvalidArgumentException("Plan exceeds block limit");
		}
		foreach ($entries as [$x, $y, $z, $state, $expected]) {
			$this->blocks["$x:$y:$z"] = [$state, $expected];
		}
	}

	public function getFor(int $x, int &$y, int $z, ChunkController $iterator, Selection $current): int
	{
		$entry = $this->blocks["$x:$y:$z"] ?? null;
		if ($entry === null || $iterator->getBlock($x, $y, $z) !== $entry[1] || $iterator->getTile($x, $y, $z) !== null) {
			return -1;
		}
		return $entry[0];
	}

	public function applySelectionContext(SelectionContext $context): void
	{
		$context->includeWalls()->includeVerticals()->includeFilling();
	}

	public function putData(ExtendedBinaryStream $stream): void
	{
		$stream->putInt(count($this->blocks));
		foreach ($this->blocks as $position => [$state, $expected]) {
			foreach (explode(":", $position) as $coordinate) {
				$stream->putInt((int) $coordinate);
			}
			$stream->putInt($state);
			$stream->putInt($expected);
		}
	}

	public function parseData(ExtendedBinaryStream $stream): void
	{
		$count = $stream->getInt();
		if ($count < 0 || $count > self::MAX_BLOCKS) {
			throw new InvalidArgumentException("Invalid plan size");
		}
		$this->blocks = [];
		for ($i = 0; $i < $count; ++$i) {
			$x = $stream->getInt();
			$y = $stream->getInt();
			$z = $stream->getInt();
			$this->blocks["$x:$y:$z"] = [$stream->getInt(), $stream->getInt()];
		}
	}
}
