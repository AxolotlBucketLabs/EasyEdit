<?php

namespace platz1de\EasyEdit\utils;

use pocketmine\utils\InternetException;

/** Load and validate a complete dataset before activating any of its files. */
final class RepoDataset
{
	public const FILES = [
		"java-to-bedrock", "bedrock-to-java", "legacy-conversion-map", "item-conversion-map",
		"bedrock-defaults", "manipulation-data", "block-tags"
	];

	/**
	 * @param array<array-key, mixed> $urls
	 * @param callable(string, string): string $read
	 * @return array<string, string>
	 */
	public static function load(array $urls, callable $read): array
	{
		$files = [];
		foreach (self::FILES as $name) {
			if (!isset($urls[$name]) || !is_string($urls[$name])) {
				throw new InternetException("Missing data URL for $name");
			}
			$data = $read($name, $urls[$name]);
			try {
				$decoded = MixedUtils::decodeJson($data, 32);
			} catch (\UnexpectedValueException) {
				throw new InternetException("Invalid data file $name");
			}
			if ($decoded === [] || !self::validEntries($name, $decoded)) {
				throw new InternetException("Invalid entries in $name");
			}
			$files[$name] = $data;
		}
		return $files;
	}

	/** @param array<array-key, mixed> $entries */
	private static function validEntries(string $name, array $entries): bool
	{
		foreach ($entries as $key => $value) {
			if (!is_string($key)) {
				return false;
			}
			$valid = match ($name) {
				"java-to-bedrock", "bedrock-to-java" => is_array($value) &&
					(!isset($value["identifier"]) || (is_array($value["identifier"]) && is_array($value["mapping"] ?? null))) &&
					(!isset($value["name"]) || is_string($value["name"])),
				"legacy-conversion-map" => preg_match('/^\d+:\d+$/D', $key) === 1 &&
					is_string($value) && str_starts_with($value, "minecraft:"),
				"item-conversion-map" => is_array($value) && is_string($value["name"] ?? null) &&
					is_int($value["damage"] ?? null),
				"bedrock-defaults" => is_array($value) && count(array_filter($value, "is_string")) === count($value),
				"block-tags" => is_array($value) && array_is_list($value) &&
					count(array_filter($value, "is_string")) === count($value),
				"manipulation-data" => is_array($value) &&
					array_diff(array_keys($value), ["rotate", "flip-x", "flip-y", "flip-z"]) === [],
				default => false
			};
			if (!$valid) {
				return false;
			}
		}
		return true;
	}
}
