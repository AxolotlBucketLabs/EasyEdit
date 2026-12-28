<?php

namespace platz1de\EasyEdit\task\editing;

use Generator;
use platz1de\EasyEdit\selection\BlockListSelection;
use platz1de\EasyEdit\selection\constructor\ShapeConstructor;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use pocketmine\world\biome\Biome;
use InvalidArgumentException;

class BiomeTask extends SelectionEditTask
{
    public function __construct(Selection $selection, private int $biome)
    {
        if ($biome < 0 || $biome >= Biome::MAX_BIOMES) {
            throw new InvalidArgumentException('Invalid biome ID');
        }
        parent::__construct($selection);
    }

    public function getTaskName(): string
    {
        return 'biome';
    }

    public function calculateEffectiveComplexity(): int
    {
        return $this->getSelection()->getSize()->volume();
    }

    public function createUndoBlockList(): BlockListSelection
    {
        $selection = $this->getSelection();
        return new StaticBlockListSelection($this->getTargetWorld(), $selection->getPos1(), $selection->getPos2(), false);
    }

    /** @return Generator<ShapeConstructor> */
    public function prepareConstructors(EditTaskHandler $handler): Generator
    {
        yield from $this->getSelection()->asShapeConstructors(function (int $x, int $y, int $z) use ($handler): void {
            $handler->changeBiome($x, $y, $z, $this->biome);
        }, $this->context);
    }

    public function putData(ExtendedBinaryStream $stream): void
    {
        parent::putData($stream);
        $stream->putInt($this->biome);
    }

    public function parseData(ExtendedBinaryStream $stream): void
    {
        parent::parseData($stream);
        $this->biome = $stream->getInt();
    }
}
