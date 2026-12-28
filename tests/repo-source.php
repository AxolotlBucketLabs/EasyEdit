<?php

declare(strict_types=1);

use platz1de\EasyEdit\utils\RepoManager;

require_once dirname(__DIR__) . '/src/platz1de/EasyEdit/utils/RepoManager.php';

$base = 'https://raw.githubusercontent.com/AxolotlBucketLabs/BedrockData/';
$legacy = $base . 'easyedit-v3.1/dataRepo.json';
$current = $base . 'easyedit/dataRepo.json';
foreach ([
    [$legacy, $current],
    [$current, $current],
    ['', ''],
    ['https://example.org/easyedit-v3.1/dataRepo.json', 'https://example.org/easyedit-v3.1/dataRepo.json'],
    [$legacy . '?custom=1', $legacy . '?custom=1'],
] as [$source, $expected]) {
    if (RepoManager::normalizeSource($source) !== $expected) {
        throw new RuntimeException('Unexpected conversion data source');
    }
}

echo 'Repository source migration passed' . PHP_EOL;
