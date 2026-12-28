<?php

declare(strict_types=1);

if ($argc !== 4) {
    throw new InvalidArgumentException('Usage: php verify.php NETWORK_OUTPUT CAPTURE_DIRECTORY SERVER_LOG');
}
[, $output, $capture, $serverLog] = $argv;
$responses = array_map(
    static fn(string $line): array => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($output, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: throw new RuntimeException('No network output')
);
foreach ($responses as $response) {
    if (($response['ok'] ?? false) !== true) {
        throw new RuntimeException('Network operation failed: ' . json_encode($response));
    }
}
$report = null;
foreach ($responses as $response) {
    if (isset($response['result']['packet_counts'])) {
        $report = $response['result'];
    }
}
if ($report === null || !($report['spawned'] ?? false) || !empty($report['errors'])
    || !($responses[array_key_last($responses)]['result']['closed'] ?? false)) {
    throw new RuntimeException('Missing successful spawn, report or clean close');
}
foreach (['AvailableCommands', 'LevelChunk', 'UpdateBlock', 'UpdateSubChunkBlocks'] as $name) {
    if (($report['packet_counts'][$name] ?? 0) < 1) {
        throw new RuntimeException("Missing packet $name");
    }
}
$messages = implode("\n", $report['messages'] ?? []);
$offset = 0;
foreach (['Selected the first position', 'Selected the second position', '8 blocks were set',
          'Selected blocks: 8', '8 blocks were pasted', '8 blocks were pasted',
          '8 blocks were pasted', 'Deselected the current selection'] as $expected) {
    $position = strpos($messages, $expected, $offset);
    if ($position === false) {
        throw new RuntimeException("Missing or out-of-order message: $expected");
    }
    $offset = $position + strlen($expected);
}
$manifest = json_decode(file_get_contents("$capture/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
if (($manifest['status'] ?? null) !== 'closed') {
    throw new RuntimeException('Capture was not closed');
}
foreach (['write_errors', 'dropped', 'truncated', 'decode_errors'] as $key) {
    if (($manifest['counts'][$key] ?? null) !== 0) {
        throw new RuntimeException("Capture has $key");
    }
}
$events = fopen("$capture/events.jsonl", 'rb') ?: throw new RuntimeException('Could not open capture events');
$commands = null;
try {
    while (($line = fgets($events)) !== false) {
        if (!str_contains($line, '"kind":"packet.decoded"') || !str_contains($line, '"name":"AvailableCommands"')) {
            continue;
        }
        $event = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        $commands = $event['data']['fields']['Commands'] ?? [];
        break;
    }
} finally {
    fclose($events);
}
if ($commands === null) {
    throw new RuntimeException('No decoded command list');
}
$byName = array_column($commands, 'Description', 'Name');
foreach (['/pos1', '/pos2', '/set', '/size', '/biome', '/chunk', '/undo', '/redo', '/deselect'] as $name) {
    if (!isset($byName[$name]) || $byName[$name] === '' || str_contains($byName[$name], 'was not found')) {
        throw new RuntimeException("Missing command help for $name");
    }
}
if (!str_contains(file_get_contents($serverLog), 'EasyEdit outgoing packet handler probe passed')) {
    throw new RuntimeException('Outgoing packet handler probe did not run');
}
echo "Bedrock network and outgoing packet checks passed\n";
