<?php

declare(strict_types=1);

use platz1de\EasyEdit\convert\ItemConvertor;
use pocketmine\data\bedrock\item\SavedItemData;
use pocketmine\nbt\tag\CompoundTag;

$server = getenv("AXOLOTL_PM_DIR");
if ($server === false || !is_file($server . "/vendor/autoload.php")) {
	throw new RuntimeException("Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies installed");
}
require_once $server . "/vendor/autoload.php";
spl_autoload_register(static function (string $class): void {
	$file = dirname(__DIR__) . "/src/" . str_replace("\\", "/", $class) . ".php";
	if (is_file($file)) {
		require_once $file;
	}
});

$map = file_get_contents(dirname(__DIR__) . "/resources/repo/item-conversion-map.json");
if ($map === false) {
	throw new RuntimeException("Cannot read item conversion map");
}
ItemConvertor::loadResourceData($map);
$bedrock = (new SavedItemData("minecraft:stone"))->toNbt();
$java = ItemConvertor::convertItemJava($bedrock);
if (!$java instanceof CompoundTag || $java->getString("id") !== "minecraft:stone") {
	throw new RuntimeException("Bedrock to Java item conversion failed");
}
$roundTrip = ItemConvertor::convertItemBedrock($java);
if (!$roundTrip instanceof CompoundTag || $roundTrip->getString(SavedItemData::TAG_NAME) !== "minecraft:stone" ||
	$roundTrip->getShort(SavedItemData::TAG_DAMAGE) !== 0) {
	throw new RuntimeException("Java to Bedrock item conversion failed");
}
$alreadyJava = CompoundTag::create()->setString("id", "minecraft:stone");
if (ItemConvertor::convertItemBedrock($roundTrip) !== $roundTrip ||
	$roundTrip->getString(SavedItemData::TAG_NAME) !== "minecraft:stone" ||
	ItemConvertor::convertItemJava($alreadyJava) !== $alreadyJava ||
	$alreadyJava->getString("id") !== "minecraft:stone") {
	throw new RuntimeException("Item conversion changed an item already in the target format");
}
echo "Item conversion round trip passed" . PHP_EOL;
