<?php

declare(strict_types=1);

use platz1de\EasyEdit\thread\output\OutputData;
use platz1de\EasyEdit\thread\output\ResultingChunkData;
use platz1de\EasyEdit\world\ChunkInformation;
use pocketmine\world\World;

$server = getenv('AXOLOTL_PM_DIR');
if ($server === false || !is_file($server . '/vendor/autoload.php')) {
    throw new RuntimeException('Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies');
}
require_once $server . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
$hash = World::chunkHash(2, -3);
$chunk = ChunkInformation::empty();
$chunk->getChunk()->setBiomeId(1, 90, 2, 42);
$original = new ResultingChunkData('test', [$hash => $chunk]);
$decoded = OutputData::fastDeserialize($original->fastSerialize());
if (!$decoded instanceof ResultingChunkData || !isset($decoded->getChunks()[$hash])
    || $decoded->getChunks()[$hash]->getChunk()->getBiomeId(1, 90, 2) !== 42) {
    throw new RuntimeException('Worker chunk output did not preserve coordinates and terrain');
}
echo 'Worker chunk output passed' . PHP_EOL;
