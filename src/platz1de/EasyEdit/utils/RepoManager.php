<?php

namespace platz1de\EasyEdit\utils;

use platz1de\EasyEdit\thread\EditThread;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\utils\InternetException;
use UnexpectedValueException;

class RepoManager
{
	private const CACHE_PREFIX = "repo_cache_";

	/** @var array<string, string> */
	private static array $files = [];
	private static int $version = 0;

	/** Map the former default to the current branch without changing custom sources. */
	public static function normalizeSource(string $repo): string
	{
		return $repo === "https://raw.githubusercontent.com/AxolotlBucketLabs/BedrockData/easyedit-v3.1/dataRepo.json"
			? "https://raw.githubusercontent.com/AxolotlBucketLabs/BedrockData/easyedit/dataRepo.json"
			: $repo;
	}

	public static function init(string $repo): void
	{
		$repo = self::normalizeSource($repo);
		self::$files = [];
		$bundled = self::getJson("dataRepo", 4);
		$current = BlockStateData::current("dummy", [])->getVersionAsString();
		$latest = $bundled["latest"] ?? null;
		$bundledVersion = is_array($latest) ? ($latest["state-version"] ?? null) : null;
		if (!is_int($bundledVersion)) {
			throw new UnexpectedValueException("Bundled dataRepo is missing its state version");
		}
		self::$version = isset($bundled[$current]) ? BlockStateData::CURRENT_VERSION : $bundledVersion;
		if ($repo === "") {
			return;
		}

		try {
			$manifest = MixedUtils::decodeJson(MixedUtils::downloadData($repo), 4);
			[$urls, $version, $cacheVersion, $fallback] = RepoManifest::select($manifest, $current, BlockStateData::CURRENT_VERSION);
			$cacheKey = $cacheVersion . "-" . (new BlockStateData("dummy", [], $version))->getVersionAsString();
			$files = null;
			if (ConfigManager::useCache()) {
				$cached = [];
				foreach (RepoDataset::FILES as $name) {
					$path = ConfigManager::getCachePath() . self::CACHE_PREFIX . $name . "_" . $cacheKey . ".json";
					if (!is_file($path) || ($data = file_get_contents($path)) === false) {
						$cached = [];
						break;
					}
					$cached[$name] = $data;
				}
				if ($cached !== []) {
					try {
						$files = RepoDataset::load($urls, static fn(string $name, string $url): string => $cached[$name]);
					} catch (InternetException) {
						// An incomplete or invalid cache must be replaced as a whole.
					}
				}
			}
			if ($files === null) {
				$files = RepoDataset::load($urls, static fn(string $name, string $url): string => MixedUtils::downloadData($url));
				if (ConfigManager::useCache()) {
					foreach ($files as $name => $data) {
						file_put_contents(ConfigManager::getCachePath() . self::CACHE_PREFIX . $name . "_" . $cacheKey . ".json", $data);
					}
				}
			}
			self::$files = $files;
			self::$version = $version;
			if ($fallback) {
				EditThread::getInstance()->getLogger()->notice("Using latest conversion data for a different server version");
			}
		} catch (InternetException $e) {
			EditThread::getInstance()->getLogger()->warning("Using bundled conversion data: " . $e->getMessage());
		}
	}

	/** @return array<string, mixed> */
	public static function getJson(string $file, int $depth): array
	{
		if (isset(self::$files[$file])) {
			return MixedUtils::decodeJson(self::$files[$file], $depth);
		}
		$path = ConfigManager::getResourcePath() . "/repo/$file.json";
		if (!is_file($path) || ($data = file_get_contents($path)) === false) {
			throw new UnexpectedValueException("Missing bundled EasyEdit data file: $path");
		}
		return MixedUtils::decodeJson($data, $depth);
	}

	public static function getVersion(): int
	{
		return self::$version;
	}
}
