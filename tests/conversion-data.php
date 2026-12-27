<?php

declare(strict_types=1);

use platz1de\EasyEdit\convert\block\BlockRotationTranslator;
use platz1de\EasyEdit\convert\block\MultiStateTranslator;
use platz1de\EasyEdit\convert\block\SimpleStateTranslator;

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

foreach (["java-to-bedrock", "bedrock-to-java", "manipulation-data"] as $name) {
	$data = json_decode(file_get_contents(dirname(__DIR__) . "/resources/repo/$name.json"), true, 512, JSON_THROW_ON_ERROR);
	foreach ($data as $key => $entry) {
		try {
			if ($name === "manipulation-data") {
				new BlockRotationTranslator($entry);
			} elseif (isset($entry["identifier"])) {
				new MultiStateTranslator($entry);
			} else {
				new SimpleStateTranslator($entry);
			}
		} catch (Throwable $error) {
			throw new RuntimeException("Failed to load $name entry $key", 0, $error);
		}
	}
	echo "$name passed" . PHP_EOL;
}
