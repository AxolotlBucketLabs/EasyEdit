<?php

declare(strict_types=1);

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\task\editing\CopyTask;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\WorldCreationOptions;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $manager = $server->getWorldManager();
    $main = $manager->getDefaultWorld() ?? throw new RuntimeException('Default world unavailable');
    $session = SessionManager::get('EasyUnload');
    switch ($params['action']) {
        case 'main':
            $name = 'EasyEditUnloadProbe';
            if ($manager->isWorldGenerated($name)) {
                $ready = $manager->getWorldByName($name) !== null || $manager->loadWorld($name);
            } else {
                $ready = $manager->generateWorld($name, WorldCreationOptions::create(), false);
            }
            if (!$ready) {
                throw new RuntimeException('Could not create test world');
            }
            $main->setBlockAt(256, 200, 256, VanillaBlocks::AIR());
            $session->runSettingTask(new SetTask(new Cube($main->getFolderName(), new BlockVector(256, 200, 256), new BlockVector(256, 200, 256)), StaticBlock::from(VanillaBlocks::STONE())));
            break;
        case 'other':
            $other = $manager->getWorldByName('EasyEditUnloadProbe') ?? throw new RuntimeException('Test world unavailable');
            $session->selectCuboid($other->getFolderName(), new BlockVector(0, 200, 0), new BlockVector(0, 200, 0));
            $session->runSettingTask(new SetTask($session->getCube(), StaticBlock::from(VanillaBlocks::GOLD())));
            break;
        case 'copy':
            $session->runTask(new CopyTask($session->getCube(), new OffGridBlockVector(0, 200, 0)))
                ->onSuccess(static fn($result) => $session->setClipboard($result->getSelection()));
            break;
        case 'unload':
            $other = $manager->getWorldByName('EasyEditUnloadProbe') ?? throw new RuntimeException('Test world unavailable');
            if (!$manager->unloadWorld($other)) {
                throw new RuntimeException('Could not unload test world');
            }
            try {
                $session->getSelection();
                throw new RuntimeException('Unloaded selection retained');
            } catch (\platz1de\EasyEdit\command\exception\NoSelectionException) {
            }
            $session->getClipboard(); // Copied data is independent of the source world.
            if (!$session->canUndo()) {
                throw new RuntimeException('Other world history was discarded');
            }
            $session->undoStep($session);
            break;
        case 'check':
            if ($main->loadChunk(16, 16) === null) {
                throw new RuntimeException('Main world chunk unavailable');
            }
            if ($session->canUndo() || !$session->canRedo() || $main->getBlockAt(256, 200, 256)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
                throw new RuntimeException('History was not cleaned correctly');
            }
            break;
        default:
            throw new RuntimeException('Unknown world unload action');
    }
    return true;
};
