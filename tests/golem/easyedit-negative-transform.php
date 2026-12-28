<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\DynamicStoredFlipTask;
use platz1de\EasyEdit\task\DynamicStoredRotateTask;
use platz1de\EasyEdit\task\editing\CopyTask;
use platz1de\EasyEdit\task\editing\DynamicPasteTask;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $session = SessionManager::get('EasyNegativeTransform');
    $snapshot = static function (int $y) use ($world): array {
        foreach ([-2, -1] as $x) {
            foreach ([-2, -1] as $z) {
                if ($world->loadChunk($x, $z) === null) {
                    throw new RuntimeException('Negative transform chunk unavailable');
                }
            }
        }
        $states = [];
        for ($x = -31; $x <= -1; ++$x) {
            for ($z = -31; $z <= -15; ++$z) {
                for ($dy = 0; $dy <= 1; ++$dy) {
                    $states[] = $world->getBlockAt($x, $y + $dy, $z)->getStateId();
                }
            }
        }
        return $states;
    };
    switch ($params['action']) {
        case 'start':
            for ($x = -31; $x <= -1; ++$x) {
                for ($z = -31; $z <= -15; ++$z) {
                    for ($y = 210; $y <= 211; ++$y) {
                        $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                        $world->setBlockAt($x, $y + 10, $z, VanillaBlocks::AIR());
                    }
                }
            }
            $world->setBlockAt(-17, 210, -17, VanillaBlocks::CHEST());
            $world->setBlockAt(-2, 211, -16, VanillaBlocks::OAK_STAIRS()->setFacing(Facing::EAST));
            $world->setBlockAt(-30, 211, -30, VanillaBlocks::GOLD());
            $chest = $world->getTileAt(-17, 210, -17);
            if (!$chest instanceof Chest) {
                throw new RuntimeException('Source chest unavailable');
            }
            $chest->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
            $GLOBALS['easyedit_negative_source'] = $snapshot(210);
            $GLOBALS['easyedit_negative_before'] = $snapshot(220);
            $selection = new Cube($world->getFolderName(), new BlockVector(-31, 210, -31), new BlockVector(-1, 211, -15));
            $session->runTask(new CopyTask($selection, new OffGridBlockVector(-31, 210, -31)))
                ->onSuccess(static function ($copy) use ($session, $world): void {
                    $id = $copy->getSelection()->toIdentifier();
                    $tasks = [new DynamicStoredRotateTask($id), new DynamicStoredRotateTask($id),
                        new DynamicStoredRotateTask($id), new DynamicStoredRotateTask($id)];
                    foreach ([Axis::X, Axis::Y, Axis::Z] as $axis) {
                        $tasks[] = new DynamicStoredFlipTask($id, $axis);
                        $tasks[] = new DynamicStoredFlipTask($id, $axis);
                    }
                    $next = static function () use (&$next, &$tasks, $session, $world, $id): void {
                        if ($tasks === []) {
                            $session->runTask(new DynamicPasteTask(
                                $world->getFolderName(), $id, new OffGridBlockVector(-31, 220, -31)
                            ))->onSuccess(static function ($paste) use ($session): void {
                                $session->addToHistory($paste->getSelection());
                                $GLOBALS['easyedit_negative_done'] = true;
                            });
                            return;
                        }
                        $session->runTask(array_shift($tasks))->onSuccess($next);
                    };
                    $next();
                });
            break;
        case 'check':
            $actual = $snapshot(220);
            $chest = $world->getTileAt(-17, 220, -17);
            if (($GLOBALS['easyedit_negative_done'] ?? false) !== true
                || $actual !== $GLOBALS['easyedit_negative_source']
                || !$chest instanceof Chest || !$chest->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND()->setCount(3))) {
                $diff = array_keys(array_diff_assoc($GLOBALS['easyedit_negative_source'], $actual));
                throw new RuntimeException('Negative transform failed, done=' . json_encode($GLOBALS['easyedit_negative_done'] ?? false)
                    . ', first mismatch=' . json_encode($diff[0] ?? null) . ', chest=' . ($chest === null ? 'missing' : get_class($chest)));
            }
            break;
        case 'undo':
            $session->undoStep($session);
            break;
        case 'undone':
            if ($snapshot(220) !== $GLOBALS['easyedit_negative_before'] || $world->getTileAt(-17, 220, -17) !== null) {
                throw new RuntimeException('Negative transform undo failed');
            }
            break;
        case 'redo':
            $session->redoStep($session);
            break;
        default:
            throw new RuntimeException('Unknown negative transform action');
    }
    return true;
};
