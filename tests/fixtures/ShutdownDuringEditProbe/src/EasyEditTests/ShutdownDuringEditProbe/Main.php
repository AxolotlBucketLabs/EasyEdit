<?php

declare(strict_types=1);

namespace EasyEditTests\ShutdownDuringEditProbe;

use platz1de\EasyEdit\api\EasyEditApi;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;

/** Disposable server only. Starts a large edit and shuts down during chunk loading. */
final class Main extends PluginBase
{
    protected function onEnable(): void
    {
        $this->getScheduler()->scheduleDelayedTask(new ClosureTask(function (): void {
            $world = $this->getServer()->getWorldManager()->getDefaultWorld();
            if ($world === null) {
                $this->getLogger()->error('Shutdown probe failed: no default world');
                $this->getServer()->shutdown();
                return;
            }
            $finished = false;
            EasyEditApi::setCuboid($world, new Vector3(10000, 100, 10000), new Vector3(10063, 163, 10063), VanillaBlocks::STONE())
                ->onComplete(static function () use (&$finished): void {
                    $finished = true;
                });
            $this->getScheduler()->scheduleDelayedTask(new ClosureTask(function () use (&$finished): void {
                $this->getLogger()->info($finished ? 'Shutdown probe failed: edit already finished' : 'Shutdown probe: stopping with edit pending');
                $this->getServer()->shutdown();
            }), 1);
        }), 40);
    }
}
