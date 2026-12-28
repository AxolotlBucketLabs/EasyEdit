<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\PolygonSelection;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\task\editing\StaticPasteTask;
use platz1de\EasyEdit\thread\ThreadStats;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use pocketmine\block\VanillaBlocks;
use pocketmine\scheduler\ClosureTask;

return static function ($agent, array $params): bool {
	$server = $agent->getServer();
	$world = $server->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	if ($params["action"] === "prepare") {
		foreach ([20, 21] as $cx) {
			foreach ([20, 21] as $cz) {
				$world->orderChunkPopulation($cx, $cz, null);
			}
		}
		return true;
	}
	if ($params["action"] === "check") {
		if (count($GLOBALS["easyedit_selection_benchmark"] ?? []) !== 4) {
			throw new RuntimeException("Benchmark did not finish");
		}
		foreach ([20, 21] as $cx) {
			foreach ([20, 21] as $cz) {
				$world->loadChunk($cx, $cz);
			}
		}
		for ($x = 320; $x <= 351; ++$x) {
			for ($z = 320; $z <= 351; ++$z) {
				for ($y = 250; $y <= 265; ++$y) {
					if ($world->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
						throw new RuntimeException("Benchmark undo did not restore air");
					}
				}
			}
		}
		return true;
	}
	foreach ([20, 21] as $cx) {
		foreach ([20, 21] as $cz) {
			if ($world->loadChunk($cx, $cz) === null) {
				throw new RuntimeException("Benchmark chunk unavailable");
			}
		}
	}
	$name = $world->getFolderName();
	$cube = new Cube($name, new BlockVector(320, 250, 320), new BlockVector(351, 265, 351));
	$polygon = new PolygonSelection($name, null, null);
	foreach ([[320, 250, 320], [351, 265, 320], [351, 265, 351], [320, 250, 351]] as $i => [$x, $y, $z]) {
		$polygon->setPos(new BlockVector($x, $y, $z), $i === 0 ? 1 : 2);
	}
	$session = SessionManager::get("EasyBench");
	$stats = ThreadStats::getInstance();
	$memory = new ReflectionProperty(ThreadStats::class, "currentMemory");
	$GLOBALS["easyedit_selection_benchmark"] = [];
	$peak = 0.0;
	$handler = EasyEdit::getInstance()->getScheduler()->scheduleRepeatingTask(new ClosureTask(static function () use ($server, &$peak): void {
		$peak = max($peak, $server->getTickUsage());
	}), 1);
	$measure = static function ($task, string $label, Closure $next) use ($session, $server, $stats, $memory, &$peak, $handler): void {
		$peak = 0.0;
		$start = hrtime(true);
		$tick = $server->getTick();
		$session->runTask($task)->onSuccess(static function ($result) use ($label, $next, $start, $tick, $server, $stats, $memory, &$peak, $handler): void {
			$row = ["operation" => $label, "blocks" => $result->getAffected(), "ms" => (hrtime(true) - $start) / 1e6,
				"ticks" => $server->getTick() - $tick, "peak_tick_usage_percent" => $peak,
				"main_bytes" => memory_get_usage(), "worker_bytes" => $memory->getValue($stats)];
			if ($row["blocks"] !== 16384) {
				throw new RuntimeException("Benchmark block count mismatch");
			}
			$GLOBALS["easyedit_selection_benchmark"][] = $row;
			echo "[EasyEdit selection benchmark] " . json_encode($row, JSON_THROW_ON_ERROR) . PHP_EOL;
			$next($result);
		});
	};
	$stone = StaticBlock::from(VanillaBlocks::STONE());
	$measure(new SetTask($cube, $stone), "cuboid set", static function ($set) use ($measure, $polygon, $stone, $handler): void {
		$measure(new StaticPasteTask($set->getSelection()->toIdentifier()->markForDeletion()), "cuboid undo", static function ($undo) use ($measure, $polygon, $stone, $handler): void {
			CleanStorageTask::from([$undo->getSelection()->toIdentifier()]);
			$measure(new SetTask($polygon, $stone), "polygon set", static function ($set) use ($measure, $handler): void {
				$measure(new StaticPasteTask($set->getSelection()->toIdentifier()->markForDeletion()), "polygon undo", static function ($undo) use ($handler): void {
					CleanStorageTask::from([$undo->getSelection()->toIdentifier()]);
					$handler->cancel();
				});
			});
		});
	});
	return true;
};
