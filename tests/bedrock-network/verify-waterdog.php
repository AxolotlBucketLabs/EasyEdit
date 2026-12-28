<?php

declare(strict_types=1);

if ($argc !== 5) {
    throw new InvalidArgumentException('Usage: php verify-waterdog.php NETWORK_OUTPUT CAPTURE_DIRECTORY PROXY_LOG GAME_LOG');
}
[, $output, $capture, $proxyLog, $gameLog] = $argv;
$responses = array_map(
    static fn(string $line): array => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($output, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: throw new RuntimeException('No network output')
);
$report = null;
foreach ($responses as $response) {
    if (($response['ok'] ?? false) !== true) {
        throw new RuntimeException('Network operation failed');
    }
    if (isset($response['result']['packet_counts'])) {
        $report = $response['result'];
    }
}
if ($report === null || !($report['spawned'] ?? false) || !empty($report['errors'])
    || !($responses[array_key_last($responses)]['result']['closed'] ?? false)) {
    throw new RuntimeException('Missing successful spawn, report or clean close');
}
foreach (['AvailableCommands' => 2, 'ChangeDimension' => 1, 'UpdateSubChunkBlocks' => 1] as $name => $minimum) {
    if (($report['packet_counts'][$name] ?? 0) < $minimum) {
        throw new RuntimeException("Missing $name after transfer");
    }
}
$messages = implode("\n", $report['messages'] ?? []);
$offset = 0;
foreach (['Selected the first position', 'Selected the second position', '4 blocks were set',
          'Selected the first position', 'Selected the second position', '4 blocks were set',
          '4 blocks were pasted'] as $expected) {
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
$proxy = file_get_contents($proxyLog);
foreach (['lobby', 'game'] as $backend) {
    if (preg_match('/Downstream \[' . $backend . '\] has\s+connected/', $proxy) !== 1) {
        throw new RuntimeException("Proxy did not connect to $backend");
    }
}
if (str_contains($proxy, 'No param type specified') || str_contains($proxy, 'Error encoding packet AvailableCommandsPacket')) {
    throw new RuntimeException('Proxy reported a command packet encoding failure');
}
if (!str_contains(file_get_contents($gameLog), 'NetEasy joined the game')) {
    throw new RuntimeException('Player did not join the game backend');
}

echo "Waterdog transfer and edit checks passed\n";
