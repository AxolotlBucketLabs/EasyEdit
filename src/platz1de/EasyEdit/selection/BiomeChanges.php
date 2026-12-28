<?php

namespace platz1de\EasyEdit\selection;

use Generator;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use pocketmine\world\biome\Biome;
use pocketmine\world\World;
use UnexpectedValueException;

/** Biome history stored as four bytes per position, grouped by chunk. */
final class BiomeChanges
{
    /** @var array<int, string> */
    private array $chunks = [];

    public function add(int $x, int $y, int $z, int $biome): void
    {
        if ($y < World::Y_MIN || $y >= World::Y_MAX || $biome < 0 || $biome >= Biome::MAX_BIOMES) {
            throw new UnexpectedValueException('Invalid biome position or ID');
        }
        $chunk = World::chunkHash($x >> 4, $z >> 4);
        $value = (($y - World::Y_MIN) << 16) | (($x & 15) << 12) | (($z & 15) << 8) | $biome;
        $this->chunks[$chunk] ??= '';
        $this->chunks[$chunk] .= pack('V', $value);
    }

    /** @return int[] */
    public function getChunks(): array
    {
        return array_keys($this->chunks);
    }

    public function count(): int
    {
        return array_sum(array_map(static fn(string $data): int => intdiv(strlen($data), 4), $this->chunks));
    }

    /** @return Generator<array{int, int, int, int}> */
    public function forChunk(int $chunk): Generator
    {
        World::getXZ($chunk, $chunkX, $chunkZ);
        $data = $this->chunks[$chunk] ?? '';
        for ($offset = 0, $length = strlen($data); $offset < $length; $offset += 4) {
            $entry = unpack('Vvalue', $data, $offset);
            if ($entry === false || !isset($entry['value']) || !is_int($entry['value'])) {
                throw new UnexpectedValueException('Invalid biome history');
            }
            $value = $entry['value'];
            yield [($chunkX << 4) + (($value >> 12) & 15), ($value >> 16) + World::Y_MIN, ($chunkZ << 4) + (($value >> 8) & 15), $value & 255];
        }
    }

    public function putData(ExtendedBinaryStream $stream): void
    {
        $stream->putInt(count($this->chunks));
        foreach ($this->chunks as $chunk => $data) {
            $stream->putLong($chunk);
            $stream->putString($data);
        }
    }

    public static function readFrom(ExtendedBinaryStream $stream): self
    {
        $result = new self();
        $count = $stream->getInt();
        for ($i = 0; $i < $count; ++$i) {
            $chunk = $stream->getLong();
            $data = $stream->getString();
            if (strlen($data) % 4 !== 0) {
                throw new UnexpectedValueException('Invalid biome history length');
            }
            $result->chunks[$chunk] = $data;
        }
        return $result;
    }
}
