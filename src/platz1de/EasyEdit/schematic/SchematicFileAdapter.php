<?php

namespace platz1de\EasyEdit\schematic;

use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\schematic\type\McEditSchematic;
use platz1de\EasyEdit\schematic\type\McStructureSchematic;
use platz1de\EasyEdit\schematic\type\SchematicType;
use platz1de\EasyEdit\schematic\type\SpongeSchematic;
use platz1de\EasyEdit\schematic\nbt\CompressedFileStream;
use platz1de\EasyEdit\selection\DynamicBlockListSelection;
use platz1de\EasyEdit\task\CancelException;
use pocketmine\nbt\BigEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use UnexpectedValueException;

class SchematicFileAdapter
{
	/** Resolve an operator-supplied name inside the schematic directory. */
	public static function resolveName(string $name, bool $write = false): ?string
	{
		if (strlen($name) > 80 || $write && !str_ends_with($name, ".schem") && strlen($name) > 74
			|| preg_match('/^(?:con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/iD', $name) === 1
			|| preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*(?:\.[A-Za-z0-9][A-Za-z0-9_-]*)*$/D', $name) !== 1
			|| $write && (str_ends_with($name, ".schematic") || str_ends_with($name, ".mcstructure"))) {
			return null;
		}
		$root = realpath(EasyEdit::getSchematicPath());
		if ($root === false) {
			return null;
		}
		$base = $root . DIRECTORY_SEPARATOR . $name;
		$extension = "." . pathinfo($name, PATHINFO_EXTENSION);
		$candidates = $write ? [str_ends_with($name, ".schem") ? $base : $base . ".schem"]
			: (isset(self::$knownExtensions[$extension]) ? [$base] : array_map(static fn(string $extension): string => $base . $extension, array_keys(self::$knownExtensions)));
		foreach ($candidates as $path) {
			if (is_link($path)) {
				return null;
			}
			if (is_file($path)) {
				$real = realpath($path);
				if ($real === false || dirname($real) !== $root || (!$write && filesize($real) > CompressedFileStream::MAX_BYTES)) {
					return null;
				}
				return $real;
			}
		}
		return $write ? $candidates[0] : null;
	}
	/**
	 * @var class<SchematicType>[] yea phpstorm...
	 * @phpstan-var class-string<SchematicType>[]
	 */
	private static array $knownExtensions = [
		".schematic" => McEditSchematic::class,
		".schem" => SpongeSchematic::class,
		".mcstructure" => McStructureSchematic::class
	];

	/**
	 * @param string                    $path
	 * @param DynamicBlockListSelection $target
	 * @throws CancelException
	 */
	public static function readIntoSelection(string $path, DynamicBlockListSelection $target): void
	{
		$file = null;
		$usedParser = null;
		if (is_file($path)) {
			$extension = "." . strtolower(pathinfo($path, PATHINFO_EXTENSION));
			if (isset(self::$knownExtensions[$extension])) {
				$file = $path;
				$usedParser = self::$knownExtensions[$extension];
			}
		} else {
			foreach (self::$knownExtensions as $extension => $parser) {
				if (is_file($path . $extension)) {
					$file = $path . $extension;
					$usedParser = $parser;
					break;
				}
			}
		}

		if ($usedParser === null || $file === null) {
			throw new UnexpectedValueException("Unknown schematic " . $path);
		}

		[$nbtParser, $read] = match ($usedParser) {
			McEditSchematic::class => [McEditSchematic::getNbtSerializer(), McEditSchematic::readIntoSelection(...)],
			SpongeSchematic::class => [SpongeSchematic::getNbtSerializer(), SpongeSchematic::readIntoSelection(...)],
			McStructureSchematic::class => [McStructureSchematic::getNbtSerializer(), McStructureSchematic::readIntoSelection(...)],
			default => throw new UnexpectedValueException("Unknown schematic parser")
		};
		if (filesize($file) > CompressedFileStream::MAX_BYTES) {
			throw new UnexpectedValueException("Schematic exceeds file size limit");
		}
		try {
			$nbt = $nbtParser->readFile($file)->mustGetCompoundTag();
			$read($nbt, $target);
		} finally {
			$nbtParser->close();
		}
	}

	/**
	 * @param string                    $path
	 * @param DynamicBlockListSelection $target
	 * @throws CancelException
	 */
	public static function createFromSelection(string $path, DynamicBlockListSelection $target): void
	{
		if (!str_ends_with($path, ".schem")) {
			$path .= ".schem";
		}

		$nbt = new CompoundTag();
		SpongeSchematic::writeFromSelection($nbt, $target);

		$nbtParser = new BigEndianNbtSerializer();
		$data = zlib_encode($nbtParser->write(new TreeRoot($nbt)), ZLIB_ENCODING_GZIP);
		if ($data === false) {
			throw new UnexpectedValueException("Failed to compress schematic data");
		}
		$temp = tempnam(dirname($path), ".easyedit-");
		if ($temp === false) {
			throw new UnexpectedValueException("Failed to create temporary schematic");
		}
		try {
			if (file_put_contents($temp, $data, LOCK_EX) !== strlen($data) || !rename($temp, $path)) {
				throw new UnexpectedValueException("Failed to save schematic");
			}
		} finally {
			if (is_file($temp)) {
				unlink($temp);
			}
		}
	}

	public static function schematicExists(string $path): bool
	{
		if (is_file($path)) {
			return true;
		}
		foreach (self::$knownExtensions as $extension => $parser) {
			if (is_file($path . $extension)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @return string[]
	 */
	public static function getSchematicList(): array
	{
		$schematics = [];
		$fileList = scandir(EasyEdit::getSchematicPath());
		if ($fileList === false) {
			return [];
		}
		foreach ($fileList as $file) {
			foreach (self::$knownExtensions as $extension => $parser) {
				if (str_ends_with($file, $extension) && self::resolveName($file) !== null) {
					$schematics[] = pathinfo($file, PATHINFO_FILENAME);
				}
			}
		}
		sort($schematics, SORT_STRING);
		return array_values(array_unique($schematics));
	}
}
