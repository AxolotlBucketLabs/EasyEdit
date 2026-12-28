<?php

declare(strict_types=1);

namespace EasyEditProbe;

use platz1de\EasyEdit\utils\LoaderManager;
use platz1de\EasyEdit\world\ChunkInformation;
use pocketmine\block\VanillaBlocks;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use RuntimeException;
use Throwable;

/** Run only on a disposable server and world. */
final class ChunkPersistenceProbe extends PluginBase
{
	protected function onEnable(): void
	{
		$this->getScheduler()->scheduleDelayedTask(new ClosureTask(function (): void {
			$world = $this->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('No default world');
			$spawn = $world->getSpawnLocation();
			$world->orderChunkPopulation($spawn->getFloorX() >> 4, $spawn->getFloorZ() >> 4, null)->onCompletion(
				fn() => $this->runProbe(),
				function (): void {
					$this->getLogger()->error('Chunk persistence probe failed: population cancelled');
					$this->getServer()->shutdown();
				}
			);
		}), 20);
	}

	private function runProbe(): void
	{
		try {
			$world = $this->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('No default world');
			$spawn = $world->getSpawnLocation();
			$cx = $spawn->getFloorX() >> 4;
			$cz = $spawn->getFloorZ() >> 4;
			$x = ($cx << 4) + 1;
			$z = ($cz << 4) + 1;
			$y = 100;
			$chunk = $world->loadChunk($cx, $cz) ?? throw new RuntimeException('Cannot load test chunk');
			$copy = clone $chunk;
			$tiles = array_map(static fn($tile) => $tile->saveNBT(), $chunk->getTiles());
			foreach ($copy->getTiles() as $tile) {
				$copy->removeTile($tile);
			}
			$expected = VanillaBlocks::GOLD()->getStateId();
			$copy->setBlockStateId($x & 15, $y, $z & 15, $expected);
			LoaderManager::injectChunk($world, $cx, $cz, new ChunkInformation($copy, $tiles), []);
			if ($world->getBlockAt($x, $y, $z)->getStateId() !== $expected) {
				throw new RuntimeException('Edited block missing in memory');
			}
			$world->save(true);
			if (!$world->unloadChunk($cx, $cz, false) || $world->loadChunk($cx, $cz) === null ||
				$world->getBlockAt($x, $y, $z)->getStateId() !== $expected) {
				throw new RuntimeException('Edited block missing after save and reload');
			}
			$this->getLogger()->info('Chunk persistence probe passed');
		} catch (Throwable $error) {
			$this->getLogger()->error('Chunk persistence probe failed: ' . $error->getMessage());
		} finally {
			$this->getServer()->shutdown();
		}
	}
}
