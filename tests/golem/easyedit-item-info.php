<?php

declare(strict_types=1);

use platz1de\EasyEdit\utils\ItemInfoUtil;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;

return static function ($agent, array $params): bool {
	foreach ([VanillaItems::STICK(), VanillaBlocks::STONE()->asItem()] as $item) {
		$info = ItemInfoUtil::createItemInfo($item);
		if ($info["{name}"] === "" || $info["{id}"] === "" || $info["{nbt}"] === "" || $info["{java_nbt}"] === "-") {
			throw new RuntimeException("Item information is incomplete for " . $item->getName());
		}
	}
	return true;
};
