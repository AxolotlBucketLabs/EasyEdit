<?php

declare(strict_types=1);

use platz1de\EasyEdit\utils\ConfigManager;
use platz1de\EasyEdit\utils\RepoManager;
use pocketmine\data\bedrock\block\BlockStateData;

$server = getenv('AXOLOTL_PM_DIR');
if ($server === false || !is_file($server . '/vendor/autoload.php')) {
	throw new RuntimeException('Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies');
}
require_once $server . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
	$file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $class) . '.php';
	if (is_file($file)) {
		require_once $file;
	}
});

(new ReflectionProperty(ConfigManager::class, 'resourcePath'))->setValue(null, dirname(__DIR__) . '/resources');
$metadata = json_decode(file_get_contents(dirname(__DIR__) . '/resources/repo/dataRepo.json'), true, 512, JSON_THROW_ON_ERROR);
$current = BlockStateData::current('dummy', [])->getVersionAsString();
$expected = isset($metadata[$current]) ? BlockStateData::CURRENT_VERSION : $metadata['latest']['state-version'];
RepoManager::init('');
if (RepoManager::getVersion() !== $expected) {
	throw new RuntimeException('Offline conversion data version does not match bundled metadata');
}
echo "Offline repository version passed\n";
