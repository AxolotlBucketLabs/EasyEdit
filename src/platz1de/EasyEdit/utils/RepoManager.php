<?php

namespace platz1de\EasyEdit\utils;

use platz1de\EasyEdit\thread\EditThread;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\utils\InternetException;
use UnexpectedValueException;

class RepoManager
{
	private const CACHE_PREFIX = "repo_cache_";

	/**
	 * @var array<string, mixed>
	 */
	private static array $repoData;
	private static bool $available = false;
	private static string $cacheVersion = "";
	private static int $version = 0;

	public static function init(string $repo): void
	{
		// Bundled conversion files have their own version even when downloads are disabled or fail.
		self::$available = false;
		self::$repoData = [];
		self::$cacheVersion = "";
		$bundled = self::getJson("dataRepo", 4);
		$current = BlockStateData::current("dummy", [])->getVersionAsString();
		$latest = $bundled["latest"] ?? null;
		$bundledVersion = is_array($latest) ? ($latest["state-version"] ?? null) : null;
		if (!is_int($bundledVersion)) {
			throw new UnexpectedValueException("Bundled dataRepo is missing its state version");
		}
		self::$version = isset($bundled[$current]) ? BlockStateData::CURRENT_VERSION : $bundledVersion;

		if ($repo !== "") {
			try {
				$repoData = MixedUtils::decodeJson(MixedUtils::downloadData($repo), 4); //leave room for more complex structures later on
				[$urls, $stateVersion, $cacheVersion, $fallback] = RepoManifest::select($repoData, $current, BlockStateData::CURRENT_VERSION);
				self::$repoData = $urls;
				self::$version = $stateVersion;
				if ($fallback) {
					EditThread::getInstance()->getLogger()->notice("Couldn't find data for this pocketmine version, using latest (" . (new BlockStateData("dummy", [], self::$version))->getVersionAsString() . ")");
				}
				self::$available = true;

				if (ConfigManager::useCache()) {
					self::$cacheVersion = $cacheVersion . "-" . (new BlockStateData("dummy", [], self::$version))->getVersionAsString();
					$cache = scandir(ConfigManager::getCachePath());
					if ($cache !== false) {
						foreach (array_diff($cache, ['.', '..']) as $file) {
							//only delete files that are known to us
							if (str_starts_with($file, self::CACHE_PREFIX) && !str_ends_with($file, "_" . self::$cacheVersion . ".json")) {
								EditThread::getInstance()->getLogger()->debug("Deleting old cache file " . $file);
								unlink(ConfigManager::getCachePath() . $file);
							}
						}
					}
				}
			} catch (InternetException $e) {
				EditThread::getInstance()->getLogger()->error("Failed to load repo data: " . $e->getMessage());
			}
		}
	}

	/**
	 * @param string $file
	 * @param int    $depth
	 * @return array<string, mixed>
	 */
	public static function getJson(string $file, int $depth): array
	{
		if (self::$available) {
			if (ConfigManager::useCache()) {
				$cache = self::CACHE_PREFIX . $file . "_" . self::$cacheVersion . ".json";
				if (is_file(ConfigManager::getCachePath() . $cache)) {
					try {
						return MixedUtils::decodeJson((string) file_get_contents(ConfigManager::getCachePath() . $cache), $depth);
					} catch (InternetException $e) {
						EditThread::getInstance()->getLogger()->warning("Failed to read cache " . $cache . ": " . $e->getMessage());
						unlink(ConfigManager::getCachePath() . $cache);
					}
				}
			}
			try {
				$url = self::$repoData[$file] ?? null;
				if (is_string($url)) {
					$data = MixedUtils::downloadData($url);
					if (ConfigManager::useCache()) {
						EditThread::getInstance()->getLogger()->debug("Caching " . $file . " to " . ConfigManager::getCachePath() . self::CACHE_PREFIX . $file . "_" . self::$cacheVersion . ".json");
						file_put_contents(ConfigManager::getCachePath() . self::CACHE_PREFIX . $file . "_" . self::$cacheVersion . ".json", $data);
					}
					return MixedUtils::decodeJson($data, $depth);
				}
				EditThread::getInstance()->getLogger()->error("Repo data does not contain $file");
			} catch (InternetException $e) {
				EditThread::getInstance()->getLogger()->warning("Failed to download datafile " . $file . ": " . $e->getMessage());
			}
		}

		$path = ConfigManager::getResourcePath() . "/repo/$file.json";
		if (!is_file($path)) {
			throw new UnexpectedValueException("Missing bundled EasyEdit data file: $path. Initialize resources/repo or use a complete PHAR.");
		}
		$data = file_get_contents($path);
		if ($data === false) {
			throw new UnexpectedValueException("Couldn't read fallback datafile " . $file);
		}

		return MixedUtils::decodeJson($data, $depth);
	}

	public static function getVersion(): int
	{
		return self::$version;
	}
}
