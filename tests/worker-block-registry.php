<?php

declare(strict_types=1);

use platz1de\EasyEdit\world\clientblock\CompoundBlock;
use platz1de\EasyEdit\world\clientblock\Registry;
use platz1de\EasyEdit\world\clientblock\RegistryUpdateTask;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\format\io\GlobalBlockStateHandlers;

$server = getenv('AXOLOTL_PM_DIR');
if ($server === false || !is_file($server . '/vendor/autoload.php')) {
	throw new RuntimeException('Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies');
}
require_once $server . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
	$prefix = 'platz1de\\EasyEdit\\';
	if (str_starts_with($class, $prefix)) {
		$file = dirname(__DIR__) . '/src/platz1de/EasyEdit/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
		if (is_file($file)) {
			require_once $file;
		}
	}
});

// Model a worker whose runtime registry already contains another plugin's ID.
$other = new CompoundBlock(5, 0, CompoundTag::create());
RuntimeBlockStateRegistry::getInstance()->register($other);
$nextId = new ReflectionProperty(BlockTypeIds::class, 'nextDynamicId');
$nextId->setValue(null, $other->getTypeId());
(new RegistryUpdateTask())->onRun();
if (RuntimeBlockStateRegistry::getInstance()->fromStateId($other->getStateId())->getTypeId() !== $other->getTypeId() ||
	!GlobalBlockStateHandlers::getSerializer()->isRegistered(Registry::OUTLINE_BLOCK())) {
	throw new RuntimeException('Worker registration changed the runtime registry or omitted the serializer');
}
echo "Worker block registry collision test passed\n";
