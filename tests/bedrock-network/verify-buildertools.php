<?php

declare(strict_types=1);

if ($argc !== 3 && $argc !== 4) {
	throw new InvalidArgumentException("Usage: php verify-buildertools.php OP_OUTPUT GUEST_OUTPUT [CONFLICT_OUTPUT]");
}
$read = static function (string $file): array {
	$lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: throw new RuntimeException("No network output");
	$report = null;
	foreach ($lines as $line) {
		$response = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
		if (($response["ok"] ?? false) !== true) {
			throw new RuntimeException("Network request failed: $line");
		}
		if (isset($response["result"]["packet_counts"])) {
			$report = $response["result"];
		}
	}
	if ($report === null || !($report["spawned"] ?? false) || !empty($report["errors"])) {
		throw new RuntimeException("Invalid network report");
	}
	return $report;
};
$operator = $read($argv[1]);
$guest = $read($argv[2]);
$messages = implode("\n", $operator["messages"] ?? []);
foreach (["Selection mode set to poly", "Polygon vertex 3", "Current mask: air", "blocks were set", "Mask cleared.",
	"Draw settings updated.", "Clipboard cleared.", "Registered biomes:", "Schematics:"] as $message) {
	if (!str_contains($messages, $message)) {
		throw new RuntimeException("Missing operator message $message");
	}
}
if (($operator["packet_counts"]["AvailableCommands"] ?? 0) < 1 || ($operator["packet_counts"]["UpdateBlock"] ?? 0) + ($operator["packet_counts"]["UpdateSubChunkBlocks"] ?? 0) < 1) {
	throw new RuntimeException("Missing command delivery or block updates");
}
if (!str_contains(implode("\n", $guest["messages"] ?? []), "don't have permission")
	|| str_contains(implode("\n", $guest["messages"] ?? []), "Main inventory cleared")) {
	throw new RuntimeException("Guest cleared inventory without permission");
}
if ($argc === 4) {
	$conflict = $read($argv[3]);
	$messages = implode("\n", $conflict["messages"] ?? []);
	if (!str_contains($messages, "Conflict probe") || !str_contains($messages, "Draw settings updated.")) {
		throw new RuntimeException("Shared and namespaced commands did not reach their respective owners");
	}
}
echo "BuilderTools compatibility network checks passed\n";
