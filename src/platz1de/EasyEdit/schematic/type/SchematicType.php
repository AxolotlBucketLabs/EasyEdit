<?php

namespace platz1de\EasyEdit\schematic\type;

use platz1de\EasyEdit\schematic\nbt\AbstractNBTSerializer;
use platz1de\EasyEdit\schematic\nbt\AbstractListTag;
use platz1de\EasyEdit\selection\DynamicBlockListSelection;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\world\World;
use UnexpectedValueException;

abstract class SchematicType
{
	public const TAG_WIDTH = "Width";
	public const TAG_HEIGHT = "Height";
	public const TAG_LENGTH = "Length";

	abstract public static function readIntoSelection(CompoundTag $nbt, DynamicBlockListSelection $target): void;

	abstract public static function getNbtSerializer(): AbstractNBTSerializer;

	protected static function rejectUnsupportedList(CompoundTag $nbt, string $name): void
	{
		$tag = $nbt->getTag($name);
		if ($tag !== null && !($tag instanceof AbstractListTag && $tag->getLength() === 0)
			&& !($tag instanceof ListTag && $tag->count() === 0)) {
			throw new UnexpectedValueException("Schematic contains unsupported $name");
		}
	}

	public static function validateDimensions(int $width, int $height, int $length): void
	{
		if ($width < 1 || $length < 1 || $height < 1 || $width > 1024 || $length > 1024
			|| $height > World::Y_MAX - World::Y_MIN || $width * $height * $length > 1048576) {
			throw new UnexpectedValueException("Schematic dimensions exceed supported limits");
		}
	}
}
