<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\exception\NoSelectionException;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\session\SessionManager;
use pocketmine\block\VanillaBlocks;

return static function ($agent, array $params): bool {
    $server = $agent->getServer();
    $world = $server->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException('World unavailable');
    $player = $server->getPlayerExact('EasyPermit') ?? throw new RuntimeException('Player unavailable');
    $session = SessionManager::get($player);
    switch ($params['action']) {
        case 'setup':
            if (!$player->hasPermission('easyedit.info') || $player->hasPermission('easyedit.select') || $player->hasPermission('easyedit.edit')) {
                throw new RuntimeException('Unexpected default permissions');
            }
            $world->setBlockAt(256, 200, 256, VanillaBlocks::AIR());
            break;
        case 'select-denied':
            try {
                $session->getSelection();
                throw new RuntimeException('Unprivileged selection succeeded');
            } catch (NoSelectionException) {
            }
            // Seed a selection to exercise the edit permission independently.
            $session->selectCuboid($world->getFolderName(), new BlockVector(256, 200, 256), new BlockVector(256, 200, 256));
            break;
        case 'edit-denied':
            if ($world->getBlockAt(256, 200, 256)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
                throw new RuntimeException('Unprivileged edit succeeded');
            }
            break;
        case 'edit-allowed':
            if (!$player->hasPermission('easyedit.edit') || $world->getBlockAt(256, 200, 256)->getTypeId() !== VanillaBlocks::STONE()->getTypeId()) {
                throw new RuntimeException('Operator edit failed');
            }
            break;
        default:
            throw new RuntimeException('Unknown permission test action');
    }
    return true;
};
