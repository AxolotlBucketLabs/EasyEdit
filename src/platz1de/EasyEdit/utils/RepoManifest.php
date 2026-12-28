<?php

namespace platz1de\EasyEdit\utils;

use pocketmine\utils\InternetException;

/** Validate a downloaded manifest before changing the active conversion version. */
final class RepoManifest
{
    /**
     * @param array<string, mixed> $manifest
     * @return array{array<string, string>, int, string, bool} URLs, state version, cache version, fallback used
     */
    public static function select(array $manifest, string $current, int $currentVersion): array
    {
        $version = $manifest['version'] ?? null;
        if (!is_string($version) || preg_match('/\A[a-zA-Z0-9._-]{1,128}\z/D', $version) !== 1) {
            throw new InternetException('Downloaded dataRepo has an invalid cache version');
        }
        $fallback = !isset($manifest[$current]);
        $entry = $manifest[$fallback ? 'latest' : $current] ?? null;
        if (!is_array($entry)) {
            throw new InternetException('Downloaded dataRepo has no compatible version or latest entry');
        }
        $stateVersion = $fallback ? ($entry['state-version'] ?? null) : $currentVersion;
        if (!is_int($stateVersion) || $stateVersion <= 0) {
            throw new InternetException('Downloaded dataRepo has an invalid state version');
        }
        $urls = [];
        foreach ($entry as $key => $url) {
            if ($key === 'state-version') {
                continue;
            }
            if (!is_string($key) || !is_string($url) || !preg_match('~\Ahttps?://~i', $url)) {
                throw new InternetException('Downloaded dataRepo contains an invalid data URL');
            }
            $urls[$key] = $url;
        }
        if ($urls === []) {
            throw new InternetException('Downloaded dataRepo contains no data URLs');
        }
        return [$urls, $stateVersion, $version, $fallback];
    }
}
