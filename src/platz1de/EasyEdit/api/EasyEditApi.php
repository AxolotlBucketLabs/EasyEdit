<?php

namespace platz1de\EasyEdit\api;

use InvalidArgumentException;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\block\Block;
use pocketmine\math\Vector3;
use pocketmine\Server;
use pocketmine\world\World;

/** Public entry point for trusted plugins. Call from the server thread. */
final class EasyEditApi
{
    public const VERSION = 1;

    public static function setCuboid(World $world, Vector3 $first, Vector3 $second, Block $block): EditOperation
    {
        if (Server::getInstance()->getWorldManager()->getWorldByName($world->getFolderName()) !== $world) {
            throw new InvalidArgumentException('World is not loaded');
        }
        foreach ([$first, $second] as $point) {
            if (!$world->isInWorld($point->getFloorX(), $point->getFloorY(), $point->getFloorZ())) {
                throw new InvalidArgumentException('Selection is outside the world');
            }
        }
        $selection = new Cube(
            $world->getFolderName(),
            BlockVector::fromVector($first),
            BlockVector::fromVector($second)
        );
        $task = new SetTask($selection, StaticBlock::from($block));
        return new EditOperation($task->storeSelections()->run());
    }
}
