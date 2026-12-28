<?php

declare(strict_types=1);

use platz1de\EasyEdit\api\EasyEditApi;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;

return static function ($agent, array $params): bool {
    $world = $agent->getServer()->getWorldManager()->getDefaultWorld();
    if ($world === null) {
        throw new RuntimeException('Test world unavailable');
    }
    if ($params['action'] === 'start') {
        $world->setBlockAt(256, 90, 256, VanillaBlocks::AIR());
        $world->setBlockAt(257, 90, 256, VanillaBlocks::AIR());
        $GLOBALS['easyedit_api_test'] = null;
        EasyEditApi::setCuboid($world, new Vector3(257, 90, 256), new Vector3(256, 90, 256), VanillaBlocks::GOLD())
            ->onComplete(static function (int $changed, ?string $error): void {
                $GLOBALS['easyedit_api_test'] = [$changed, $error];
            });
        try {
            EasyEditApi::setCuboid($world, new Vector3(0, -1000, 0), new Vector3(0, 0, 0), VanillaBlocks::STONE());
            throw new RuntimeException('Out-of-world selection was accepted');
        } catch (InvalidArgumentException) {
        }
    } elseif (($GLOBALS['easyedit_api_test'] ?? null) !== [2, null]
        || $world->getBlockAt(256, 90, 256)->getTypeId() !== VanillaBlocks::GOLD()->getTypeId()
        || $world->getBlockAt(257, 90, 256)->getTypeId() !== VanillaBlocks::GOLD()->getTypeId()) {
        throw new RuntimeException('API operation did not complete as expected');
    }
    return true;
};
