<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\CutTask;
use platz1de\EasyEdit\task\editing\DynamicPasteTask;
use platz1de\EasyEdit\task\editing\SetTask;
use platz1de\EasyEdit\utils\ConfigManager;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $session = SessionManager::get('EasyDepth');
    $depth = new ReflectionProperty(ConfigManager::class, 'historyDepth');
    $checkChest = static function (int $x, int $z) use ($world): void {
        if ($world->loadChunk($x >> 4, $z >> 4) === null) {
            throw new RuntimeException('Chunk unavailable');
        }
        $tile = $world->getTileAt($x, 90, $z);
        if (!$tile instanceof Chest || !$tile->getInventory()->getItem(0)->equalsExact(VanillaItems::DIAMOND()->setCount(3))) {
            throw new RuntimeException('Chest inventory missing');
        }
    };
    switch ($params['action']) {
        case 'setup':
            $GLOBALS['easyedit_old_depth'] = $depth->getValue();
            $depth->setValue(null, 2);
            $world->setBlockAt(271, 90, 271, VanillaBlocks::CHEST());
            $tile = $world->getTileAt(271, 90, 271);
            if (!$tile instanceof Chest) {
                throw new RuntimeException('Test chest unavailable');
            }
            $tile->getInventory()->setItem(0, VanillaItems::DIAMOND()->setCount(3));
            $world->setBlockAt(300, 90, 300, VanillaBlocks::AIR());
            $world->setBlockAt(301, 90, 300, VanillaBlocks::AIR());
            $selection = new Cube($world->getFolderName(), new BlockVector(271, 90, 271), new BlockVector(271, 90, 271));
            $session->runTask(new CutTask($selection, new OffGridBlockVector(271, 90, 271)))
                ->onSuccess(static function ($result) use ($session): void {
                    $session->addToHistory($result->getSelection());
                    $session->setClipboard($result->getClipboard());
                });
            break;
        case 'paste':
            $session->runEditTask('blocks-pasted', new DynamicPasteTask($world->getFolderName(), $session->getClipboard(), new OffGridBlockVector(300, 90, 300)));
            break;
        case 'third':
            $checkChest(300, 300);
            $session->runSettingTask(new SetTask(new Cube($world->getFolderName(), new BlockVector(301, 90, 300), new BlockVector(301, 90, 300)), StaticBlock::from(VanillaBlocks::DIRT())));
            break;
        case 'undone':
            $world->loadChunk(18, 18);
            $world->loadChunk(16, 16);
            if ($session->canUndo() || !$session->canRedo()
                || $world->getBlockAt(271, 90, 271)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()
                || $world->getBlockAt(300, 90, 300)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()
                || $world->getBlockAt(301, 90, 300)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
                throw new RuntimeException('History depth or undo was incorrect');
            }
            break;
        case 'redone':
            $checkChest(300, 300);
            $world->loadChunk(18, 18);
            if ($world->getBlockAt(301, 90, 300)->getTypeId() !== VanillaBlocks::DIRT()->getTypeId()) {
                throw new RuntimeException('Redo did not restore the final edit');
            }
            $depth->setValue(null, $GLOBALS['easyedit_old_depth']);
            break;
        default:
            throw new RuntimeException('Unknown history depth action');
    }
    return true;
};
