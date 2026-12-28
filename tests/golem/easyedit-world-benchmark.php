<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\CopyTask;
use platz1de\EasyEdit\task\editing\DynamicPasteTask;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\task\editing\StaticPasteTask;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use platz1de\EasyEdit\thread\ThreadStats;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;

/** Disposable world only. Measures end-to-end operations and sampled memory. */
return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    if ($params['action'] === 'check') {
        if (!isset($GLOBALS['easyedit_world_benchmark']) || count($GLOBALS['easyedit_world_benchmark']) !== 4) {
            throw new RuntimeException('Benchmark did not complete');
        }
        foreach ($GLOBALS['easyedit_world_benchmark'] as $row) {
            if ($row[1] !== 16384) {
                throw new RuntimeException('Benchmark block count differs: ' . $row[0]);
            }
        }
        if ($world->loadChunk(20, 20) === null || $world->getBlockAt(320, 200, 320)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
            throw new RuntimeException('Benchmark undo failed');
        }
        return true;
    }
    $session = SessionManager::get('EasyBench');
    $name = $world->getFolderName();
    $selection = new Cube($name, new BlockVector(256, 200, 256), new BlockVector(287, 215, 287));
    $stats = ThreadStats::getInstance();
    $memory = new ReflectionProperty(ThreadStats::class, 'currentMemory');
    $GLOBALS['easyedit_world_benchmark'] = [];
    $run = static function ($task, string $label, Closure $next) use ($session, $stats, $memory): void {
        $start = hrtime(true);
        $session->runTask($task)->onFail(static function (string $error): void {
            $GLOBALS['easyedit_benchmark_error'] = $error;
        })->onSuccess(static function ($result) use ($start, $label, $next, $stats, $memory): void {
            $row = [$label, $result->getAffected(), (hrtime(true) - $start) / 1e6, memory_get_usage(), $memory->getValue($stats)];
            $GLOBALS['easyedit_world_benchmark'][] = $row;
            echo '[EasyEdit benchmark] ' . json_encode($row, JSON_THROW_ON_ERROR) . PHP_EOL;
            $next($result);
        });
    };
    $run(new SetTask($selection, StaticBlock::from(VanillaBlocks::STONE())), 'set', static function ($set) use ($world, $run, $selection, $name): void {
        if ($world->loadChunk(16, 16) === null) {
            throw new RuntimeException('Source chunk unavailable');
        }
        $world->setBlockAt(256, 200, 256, VanillaBlocks::CHEST());
        $chest = $world->getTileAt(256, 200, 256);
        if (!$chest instanceof Chest) {
            throw new RuntimeException('Source chest unavailable');
        }
        $chest->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
        $run(new CopyTask($selection, new OffGridBlockVector(256, 200, 256)), 'copy', static function ($copy) use ($world, $run, $name, $set): void {
            $clipboard = $copy->getSelection()->toIdentifier();
            $run(new DynamicPasteTask($name, $clipboard, new OffGridBlockVector(320, 200, 320)), 'paste', static function ($paste) use ($world, $run, $clipboard, $set): void {
                $world->loadChunk(20, 20);
                $chest = $world->getTileAt(320, 200, 320);
                if (!$chest instanceof Chest || !$chest->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND()->setCount(3))) {
                    throw new RuntimeException('Pasted chest inventory missing');
                }
                $undo = $paste->getSelection()->toIdentifier()->markForDeletion();
                $run(new StaticPasteTask($undo), 'undo', static function ($result) use ($clipboard, $set): void {
                    $ids = [$clipboard, $set->getSelection()->toIdentifier(), $result->getSelection()->toIdentifier()];
                    CleanStorageTask::from($ids);
                });
            });
        });
    });
    return true;
};
