<?php

declare(strict_types=1);

use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\world\ChunkInformation;
use pocketmine\block\VanillaBlocks;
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

$info = ChunkInformation::empty();
$stone = VanillaBlocks::STONE()->getStateId();
$info->getChunk()->setBlockStateId(1, World::Y_MIN, 1, $stone);
$stream = new ExtendedBinaryStream();
$info->putData($stream);
$restored = ChunkInformation::readFrom(new ExtendedBinaryStream($stream->getBuffer()));
foreach ([$info, $restored] as $chunk) {
    for ($y = World::Y_MIN; $y < World::Y_MAX; ++$y) {
        if ($chunk->getChunk()->getBlockStateId(0, $y, 0) !== 0) {
            throw new RuntimeException("Unwritten block at Y=$y must remain the selection sentinel");
        }
    }
    if ($chunk->getChunk()->getBlockStateId(1, World::Y_MIN, 1) !== $stone) {
        throw new RuntimeException('Written block was lost');
    }
}
echo "Empty selection chunks and serialization passed\n";
