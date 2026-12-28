<?php

declare(strict_types=1);

use platz1de\EasyEdit\EasyEdit;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\nbt\BigEndianNbtSerializer;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\Position;

return static function ($agent, array $params): bool {
	$world = $agent->getServer()->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("No world");
	$player = $agent->getServer()->getPlayerExact("EasyFmt") ?? throw new RuntimeException("No player");
	$dir = EasyEdit::getSchematicPath();
	$action = $params["action"];
	if ($action === "prepare") {
		for ($cx = 1; $cx <= 3; ++$cx) {
			for ($cz = 1; $cz <= 3; ++$cz) {
				$world->orderChunkPopulation($cx, $cz, null);
			}
		}
	} elseif ($action === "fixtures") {
		$legacy = CompoundTag::create()->setShort("Width", 3)->setShort("Height", 1)->setShort("Length", 1)
			->setByteArray("Blocks", "\x01\x00\x01")->setByteArray("Data", "\x00\x00\x00");
		$writer = new BigEndianNbtSerializer();
		file_put_contents($dir . "roadmap-legacy.schematic", gzencode($writer->write(new TreeRoot($legacy))));
		$legacy->setByteArray("AddBlocks", "\x10");
		file_put_contents($dir . "roadmap-invalid.schematic", gzencode($writer->write(new TreeRoot($legacy))));
		$ints = static fn(array $values): ListTag => new ListTag(array_map(static fn(int $v): IntTag => new IntTag($v), $values), NBT::TAG_Int);
		$serializer = GlobalBlockStateHandlers::getSerializer();
		$palette = new ListTag([
			$serializer->serialize(VanillaBlocks::STONE()->getStateId())->toNbt(),
			$serializer->serialize(VanillaBlocks::AIR()->getStateId())->toNbt(),
			$serializer->serialize(VanillaBlocks::OAK_STAIRS()->setFacing(Facing::EAST)->getStateId())->toNbt()
		], NBT::TAG_Compound);
		$default = CompoundTag::create()->setTag("block_palette", $palette)->setTag("block_position_data", new CompoundTag());
		$structure = CompoundTag::create()->setTag("block_indices", new ListTag([$ints([0, 1, 2]), $ints([-1, -1, -1])], NBT::TAG_List))
			->setTag("palette", CompoundTag::create()->setTag("default", $default))->setTag("entities", new ListTag([], NBT::TAG_Compound));
		$root = CompoundTag::create()->setInt("format_version", 1)->setTag("size", $ints([3, 1, 1]))
			->setTag("structure_world_origin", $ints([0, 0, 0]))->setTag("structure", $structure);
		$writer = new LittleEndianNbtSerializer();
		file_put_contents($dir . "roadmap-structure.mcstructure", gzencode($writer->write(new TreeRoot($root))));
		for ($x = 40; $x <= 42; ++$x) {
			$world->setBlockAt($x, 90, 40, VanillaBlocks::GOLD());
		}
		$player->teleport(new Position(40, 90, 40, $world));
	} elseif ($action === "legacy" || $action === "structure") {
		for ($x = 40; $x <= 42; ++$x) {
			$expected = $x === 41 ? VanillaBlocks::AIR() : VanillaBlocks::STONE();
			if ($action === "structure" && $x === 42) {
				$expected = VanillaBlocks::OAK_STAIRS()->setFacing(Facing::EAST);
			}
			if (!$world->getBlockAt($x, 90, 40)->isSameState($expected)) {
				throw new RuntimeException("$action import mismatch at $x");
			}
		}
	} elseif ($action === "restored") {
		for ($x = 40; $x <= 42; ++$x) {
			if (!$world->getBlockAt($x, 90, 40)->isSameState(VanillaBlocks::GOLD())) {
				throw new RuntimeException("Import or undo changed unexpected blocks");
			}
		}
	} elseif ($action === "cleanup") {
		foreach (["roadmap-legacy.schematic", "roadmap-invalid.schematic", "roadmap-structure.mcstructure"] as $file) {
			if (is_file($dir . $file)) {
				unlink($dir . $file);
			}
		}
	} else {
		throw new RuntimeException("Unknown action");
	}
	return true;
};
