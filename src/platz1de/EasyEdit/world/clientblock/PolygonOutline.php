<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\world\clientblock;

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\PolygonSelection;
use platz1de\EasyEdit\utils\PacketUtils;
use pocketmine\block\VanillaBlocks;
use pocketmine\player\Player;

/** A bounded, client-only preview of polygon edges. */
class PolygonOutline extends ClientSideBlock
{
	/** @var list<BlockVector> */
	private array $positions = [];

	public function __construct(private PolygonSelection $selection)
	{
		parent::__construct();
		$points = $selection->getColumns();
		$minY = $selection->getPos1()->y;
		$maxY = $selection->getPos2()->y;
		$length = 0;
		foreach ($points as $i => [$x, $z]) {
			[$nx, $nz] = $points[($i + 1) % count($points)];
			$length += max(abs($nx - $x), abs($nz - $z), 1) * 2 + $maxY - $minY;
		}
		$stride = max(1, (int) ceil($length / 512));
		$positions = [];
		$add = static function (int $x, int $y, int $z) use (&$positions): void {
			$positions["$x:$y:$z"] = new BlockVector($x, $y, $z);
		};
		foreach ($points as $i => [$x, $z]) {
			[$nx, $nz] = $points[($i + 1) % count($points)];
			$steps = max(abs($nx - $x), abs($nz - $z), 1);
			for ($j = 0; $j <= $steps; $j += $stride) {
				$px = (int) round($x + ($nx - $x) * $j / $steps);
				$pz = (int) round($z + ($nz - $z) * $j / $steps);
				$add($px, $minY, $pz);
				$add($px, $maxY, $pz);
			}
			for ($y = $minY; $y <= $maxY; $y += $stride) {
				$add($x, $y, $z);
			}
			$add($x, $maxY, $z);
		}
		$this->positions = array_values($positions);
	}

	public function send(Player $player): void
	{
		if ($this->selection->getWorldName() !== $player->getWorld()->getFolderName()) {
			return;
		}
		foreach ($this->positions as $pos) {
			if ($player->isUsingChunk($pos->x >> 4, $pos->z >> 4)) {
				PacketUtils::sendFakeBlockAt($player, $pos->toVector(), VanillaBlocks::GLASS());
			}
		}
	}

	public function remove(Player $player): void
	{
		if ($this->selection->getWorldName() !== $player->getWorld()->getFolderName()) {
			return;
		}
		foreach ($this->positions as $pos) {
			if ($player->isUsingChunk($pos->x >> 4, $pos->z >> 4)) {
				PacketUtils::resendBlock($pos->toVector(), $player->getWorld(), $player);
			}
		}
	}

	public function checkResend(Player $player): void
	{
		$this->send($player);
	}

	public function update(Player $player): void {}

	public function resendChunk(Player $player, int $chunkX, int $chunkZ): void
	{
		if ($this->selection->getWorldName() !== $player->getWorld()->getFolderName()) {
			return;
		}
		foreach ($this->positions as $pos) {
			if (($pos->x >> 4) === $chunkX && ($pos->z >> 4) === $chunkZ) {
				PacketUtils::sendFakeBlockAt($player, $pos->toVector(), VanillaBlocks::GLASS());
			}
		}
	}
}
