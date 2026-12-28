<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\CommandManager;
use platz1de\EasyEdit\session\SessionManager;
use platz1de\EasyEdit\utils\BlockInfoTool;
use platz1de\EasyEdit\utils\Messages;

return static function ($agent, array $params): bool {
    if (CommandManager::getKnownCommand('/size') === null) {
        throw new RuntimeException('Selection size command is not registered');
    }
    foreach (['selection-size', 'selection-size-counted'] as $key) {
        $message = Messages::translate($key);
        foreach (['{world}', '{x}', '{y}', '{z}', '{volume}'] as $placeholder) {
            if (!str_contains($message, $placeholder)) {
                throw new RuntimeException("Missing $placeholder in $key");
            }
        }
    }
    if (!str_contains(Messages::translate('selection-size-counted'), '{count}')) {
        throw new RuntimeException('Selection count message is incomplete');
    }
    foreach (['{world}', '{biome}', '{biome_id}'] as $placeholder) {
        if (!str_contains(Messages::translate('block-info'), $placeholder)) {
            throw new RuntimeException("Missing $placeholder in block info");
        }
    }
    $server = $agent->getServer();
    $player = $server->getPlayerExact('EasyInfo');
    $world = $server->getWorldManager()->getDefaultWorld();
    if ($player === null || $world === null) {
        throw new RuntimeException('Test player or world unavailable');
    }
    BlockInfoTool::display(SessionManager::get($player), $world->getBlockAt(256, 90, 256));
    return true;
};
