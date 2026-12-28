<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\pattern;

use platz1de\EasyEdit\pattern\block\BlockType;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;

final class BlockMask
{
	public function __construct(private BlockType $block, private bool $inverted = false) {}

	public function matches(int $state): bool
	{
		return $this->block->equals($state) !== $this->inverted;
	}

	public function serialize(): string
	{
		$stream = new ExtendedBinaryStream();
		$stream->putBool($this->inverted);
		$stream->putString($this->block->fastSerialize());
		return $stream->getBuffer();
	}

	public static function deserialize(string $data): self
	{
		$stream = new ExtendedBinaryStream($data);
		$inverted = $stream->getBool();
		return new self(BlockType::fastDeserialize($stream->getString()), $inverted);
	}
}
