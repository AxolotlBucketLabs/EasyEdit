<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\brush;

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\block\StaticBlock;
use platz1de\EasyEdit\pattern\functional\GravityPattern;
use platz1de\EasyEdit\pattern\logic\selection\SidesPattern;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\Cylinder;
use platz1de\EasyEdit\selection\Sphere;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\SetTask;
use pocketmine\block\BlockTypeIds;
use pocketmine\world\Position;

final class DrawSettings
{
	public function __construct(public readonly string $shape, public readonly int $radius, public readonly bool $falling) {}

	public function draw(Session $session, Position $target): void
	{
		$block = $session->asPlayer()->getInventory()->getItemInHand()->getBlock();
		if ($block->getTypeId() === BlockTypeIds::AIR) {
			$session->sendMessage("draw-no-block");
			return;
		}
		$world = $target->getWorld()->getFolderName();
		$point = OffGridBlockVector::fromVector($target);
		$r = $this->radius;
		$shape = match ($this->shape) {
			"cube", "hcube" => new Cube($world, BlockVector::fromVector($target)->add(-$r, -$r, -$r), BlockVector::fromVector($target)->add($r, $r, $r)),
			"sphere", "hsphere" => new Sphere($world, $point, $r),
			"cylinder", "hcylinder" => new Cylinder($world, $point->down($r), $r, 2 * $r + 1),
			default => throw new \InvalidArgumentException("Unknown draw shape")
		};
		$pattern = StaticBlock::from($block);
		if (str_starts_with($this->shape, "h")) {
			$pattern = new SidesPattern(1, [$pattern]);
		}
		if ($this->falling) {
			$pattern = new GravityPattern([$pattern]);
		}
		$session->runSettingTask(new SetTask($shape, $pattern));
	}
}
