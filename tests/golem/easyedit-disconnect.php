<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld();
    if ($world === null) {
        throw new RuntimeException('Test world unavailable');
    }
    $samples = [[256, 200, 256], [271, 210, 271], [272, 210, 272], [287, 219, 287]];
    $load = static function () use ($world, $samples): void {
        foreach ($samples as [$x, , $z]) {
            if ($world->loadChunk($x >> 4, $z >> 4) === null) {
                throw new RuntimeException('Test chunk could not be loaded');
            }
        }
    };
    if ($params['action'] === 'start') {
        $player = $server->getPlayerExact('EasyQuit') ?? throw new RuntimeException('Test player unavailable');
        $load();
        foreach ($samples as [$x, $y, $z]) {
            $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
        }
        $session = SessionManager::get($player);
        $GLOBALS['easyedit_quit_result'] = null;
        $session->runTask(new SetTask(new Cube($world->getFolderName(), new BlockVector(256, 200, 256), new BlockVector(287, 219, 287)), StaticBlock::from(VanillaBlocks::STONE())))
            ->onFail(static function (string $error): void {
                $GLOBALS['easyedit_quit_result'] = $error;
            })
            ->then(static function ($result) use ($session): void {
                $session->addToHistory($result->getSelection());
                $GLOBALS['easyedit_quit_result'] ??= $result->getAffected();
            });
        $player->disconnect('Disconnect during edit');
        return true;
    }
    $session = SessionManager::get('EasyQuit', false);
    $load();
    if ($params['action'] === 'undo') {
        if ($server->getPlayerExact('EasyQuit') !== null || !$session->canUndo()) {
            throw new RuntimeException('Disconnected edit did not retain history');
        }
        foreach ($samples as [$x, $y, $z]) {
            if ($world->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::STONE()->getTypeId()) {
                throw new RuntimeException("Edit did not complete after disconnect at $x, $y, $z: " . $world->getBlockAt($x, $y, $z)->getName() . '; result ' . json_encode($GLOBALS['easyedit_quit_result']));
            }
        }
        $session->undoStep($session);
    } elseif ($params['action'] === 'check') {
        foreach ($samples as [$x, $y, $z]) {
            if ($world->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
                throw new RuntimeException('Undo after disconnect failed');
            }
        }
        if (!$session->canRedo()) {
            throw new RuntimeException('Redo history missing after disconnect');
        }
    }
    return true;
};
