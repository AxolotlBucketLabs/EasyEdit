<?php

declare(strict_types=1);

use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\thread\input\task\CancelTaskData;
use platz1de\EasyEdit\thread\ThreadStats;
use pocketmine\block\VanillaBlocks;
use pocketmine\scheduler\ClosureTask;
use pocketmine\Server;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $session = SessionManager::get('EasyCancel');
    if ($params['action'] === 'start') {
        $GLOBALS['easyedit_cancel_result'] = null;
        $GLOBALS['easyedit_cancel_requested'] = false;
        $stats = ThreadStats::getInstance();
        $progress = new ReflectionProperty(ThreadStats::class, 'progress');
        $useCommand = ($params['command'] ?? false) === true;
        $handler = null;
        $handler = EasyEdit::getInstance()->getScheduler()->scheduleRepeatingTask(new ClosureTask(static function () use ($session, $stats, $progress, $useCommand, &$handler): void {
            $value = $progress->getValue($stats);
            if ($stats->hasTask() && $value > 0 && $value < 1) {
                $GLOBALS['easyedit_cancel_requested'] = true;
                if ($useCommand) {
                    Server::getInstance()->dispatchCommand($session->asPlayer(), '/cancel');
                } else {
                    CancelTaskData::from($session->getIdentifier());
                }
                $handler->cancel();
            } elseif ($GLOBALS['easyedit_cancel_result'] !== null) {
                $handler->cancel();
            }
        }), 1);
        $session->runTask(new SetTask(new Cube($world->getFolderName(), new BlockVector(256, 160, 256), new BlockVector(319, 287, 319)), StaticBlock::from(VanillaBlocks::STONE())))
            ->onCancel(static function (): void { $GLOBALS['easyedit_cancelled'] = true; })
            ->then(static function ($result) use ($session): void {
                $GLOBALS['easyedit_cancel_result'] = $result->getAffected();
                $session->addToHistory($result->getSelection());
            });
    } elseif ($params['action'] === 'undo') {
        $count = $GLOBALS['easyedit_cancel_result'];
        if (!($GLOBALS['easyedit_cancel_requested'] ?? false) || !($GLOBALS['easyedit_cancelled'] ?? false)
            || !is_int($count) || $count <= 0 || $count >= 524288 || !$session->canUndo()) {
            throw new RuntimeException('Expected a partial cancelled edit with undo history, got ' . json_encode($count));
        }
        $session->undoStep($session);
    } elseif ($params['action'] === 'check') {
        for ($x = 16; $x <= 19; ++$x) {
            for ($z = 16; $z <= 19; ++$z) {
                if ($world->loadChunk($x, $z) === null || $world->getBlockAt($x * 16, 250, $z * 16)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
                    throw new RuntimeException('Partial undo did not restore the original blocks');
                }
            }
        }
        if (!$session->canRedo()) {
            throw new RuntimeException('Partial undo did not create redo history');
        }
    } else {
        throw new RuntimeException('Unknown cancellation action');
    }
    return true;
};
