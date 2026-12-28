<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\AxisAlignedBB;
use pocketmine\player\GameMode;
use pocketmine\promise\Promise;
use pocketmine\world\Position;

/** Run only in a disposable world. */
return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $player = $agent->getServer()->getPlayerExact('EasyCollision') ?? throw new RuntimeException('Player unavailable');
    $session = SessionManager::get('EasyCollision');
    $box = new AxisAlignedBB(-17, 200, -17, -14, 201, -14);
    $check = static function (int $count) use ($world, $player, $box): void {
        if ($player->isClosed() || $world->getEntity($player->getId()) !== $player) {
            throw new RuntimeException('Player entity was lost');
        }
        if (count($world->getBlockCollisionBoxes($box)) !== $count) {
            throw new RuntimeException('Collision boxes did not match the edited blocks');
        }
    };
    switch ($params['action']) {
        case 'generate':
            $player->setGamemode(GameMode::CREATIVE);
            $promises = [];
            foreach ([-2, -1] as $x) {
                foreach ([-2, -1] as $z) {
                    $promises[] = $world->orderChunkPopulation($x, $z, null);
                }
            }
            Promise::all($promises)->onCompletion(
                static function (): void { $GLOBALS['easyedit_collision_ready'] = true; },
                static function (): void { $GLOBALS['easyedit_collision_ready'] = false; }
            );
            break;
        case 'setup':
            if (($GLOBALS['easyedit_collision_ready'] ?? false) !== true) {
                throw new RuntimeException('Negative chunks were not generated');
            }
            for ($x = -17; $x <= -15; ++$x) {
                for ($z = -17; $z <= -15; ++$z) {
                    $world->setBlockAt($x, 200, $z, VanillaBlocks::AIR());
                }
            }
            $world->setBlockAt(-13, 200, -13, VanillaBlocks::STONE());
            $player->teleport(new Position(-12.5, 201, -12.5, $world));
            $check(0); // Warm the collision cache before replacing the chunks.
            $session->runSettingTask(new SetTask(
                new Cube($world->getFolderName(), new BlockVector(-17, 200, -17), new BlockVector(-15, 200, -15)),
                StaticBlock::from(VanillaBlocks::STONE())
            ));
            break;
        case 'changed':
        case 'redone':
            $check(9);
            break;
        case 'undone':
            $check(0);
            break;
        case 'undo':
            $session->undoStep($session);
            break;
        case 'redo':
            $session->redoStep($session);
            break;
        case 'save':
            $check(9);
            $world->save(true);
            $player->teleport($world->getSafeSpawn());
            break;
        case 'reload':
            foreach ([-2, -1] as $x) {
                foreach ([-2, -1] as $z) {
                    if (!$world->unloadChunk($x, $z) || $world->loadChunk($x, $z) === null) {
                        throw new RuntimeException('Could not reload saved negative chunk');
                    }
                }
            }
            $check(9);
            break;
        default:
            throw new RuntimeException('Unknown collision action');
    }
    return true;
};
