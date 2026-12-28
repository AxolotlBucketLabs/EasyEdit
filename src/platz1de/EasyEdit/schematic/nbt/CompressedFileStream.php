<?php

namespace platz1de\EasyEdit\schematic\nbt;

use pocketmine\utils\BinaryStream;
use pocketmine\utils\BinaryDataException;

class CompressedFileStream extends BinaryStream
{
	public const MAX_BYTES = 67108864;
	private CompressedFileReader $file;

	public function __construct(string $fileName)
	{
		$this->file = new CompressedFileReader($fileName);

		parent::__construct();
	}

	public function get(int $len): string
	{
		if ($len < 0 || $this->offset < 0 || $len > self::MAX_BYTES - $this->offset) {
			throw new BinaryDataException("Schematic exceeds the decompressed size limit");
		}
		$ret = $this->file->get($len, $this->offset);
		$this->offset += $len;
		return $ret;
	}

	public function setOffset(int $offset): void
	{
		if ($offset < 0 || $offset > self::MAX_BYTES) {
			throw new BinaryDataException("Invalid schematic offset");
		}
		$this->offset = $offset;
	}

	public function close(): void
	{
		$this->file->close();
	}

	/**
	 * Optimizes the stream for high-frequency access.
	 * Clones the file reader to avoid seeking back and forth.
	 *
	 * Make sure you manually call {@link close()} on this after you are done with it.
	 */
	public function optimizeHighFrequencyAccess(): void
	{
		$this->file = clone $this->file;
	}
}
