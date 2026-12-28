<?php

declare(strict_types=1);

use platz1de\EasyEdit\utils\RepoManifest;
use pocketmine\utils\InternetException;

$server = getenv('AXOLOTL_PM_DIR');
if ($server === false || !is_file($server . '/vendor/autoload.php')) {
    throw new RuntimeException('Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies');
}
require_once $server . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/src/platz1de/EasyEdit/utils/RepoManifest.php';

$manifest = json_decode(file_get_contents(dirname(__DIR__) . '/resources/repo/dataRepo.json'), true, 512, JSON_THROW_ON_ERROR);
[$urls, $state, $version, $fallback] = RepoManifest::select($manifest, 'unavailable', 123);
if (!$fallback || $state !== $manifest['latest']['state-version'] || $version !== $manifest['version'] || !isset($urls['java-to-bedrock'])) {
    throw new RuntimeException('Latest manifest selection failed');
}
[$urls, $state, , $fallback] = RepoManifest::select($manifest, '1.21.60.33', 123);
if ($fallback || $state !== 123 || !isset($urls['java-to-bedrock'])) {
    throw new RuntimeException('Exact manifest selection failed');
}
foreach ([
    [],
    ['version' => '../unsafe', 'latest' => ['state-version' => 1]],
    ['version' => 'v1', 'latest' => 'invalid'],
    ['version' => 'v1', 'latest' => ['state-version' => 'wrong']],
    ['version' => 'v1', 'latest' => ['state-version' => 1, 'java-to-bedrock' => []]],
    ['version' => 'v1', 'latest' => ['state-version' => 1]],
] as $invalid) {
    try {
        RepoManifest::select($invalid, 'unavailable', 123);
        throw new RuntimeException('Invalid manifest was accepted');
    } catch (InternetException) {
    }
}
echo 'Repository manifest validation passed' . PHP_EOL;
