<?php

declare(strict_types=1);

$resources = dirname(__DIR__) . '/resources';
$defaults = yaml_parse_file($resources . '/messages.yml');
if (!is_array($defaults)) {
    throw new RuntimeException('Could not read default messages');
}
unset($defaults['message-version']);

$placeholders = static function (string|array $value): array {
    $text = is_array($value) ? implode("\n", $value) : $value;
    preg_match_all('/\{[a-zA-Z0-9_-]+\}/', $text, $matches);
    $tokens = array_unique($matches[0]);
    sort($tokens);
    return $tokens;
};

$files = glob($resources . '/lang/*.yml');
if ($files === false || $files === []) {
    throw new RuntimeException('No translations found');
}
foreach ($files as $file) {
    $messages = yaml_parse_file($file);
    if (!is_array($messages)) {
        throw new RuntimeException('Could not read ' . basename($file));
    }
    $missing = array_diff_key($defaults, $messages);
    $extra = array_diff_key($messages, $defaults);
    if ($missing !== [] || $extra !== []) {
        throw new RuntimeException(basename($file) . ' has mismatched keys ' . json_encode([
            'missing' => array_keys($missing), 'extra' => array_keys($extra)
        ], JSON_THROW_ON_ERROR));
    }
    foreach ($defaults as $key => $default) {
        if ($placeholders($default) !== $placeholders($messages[$key])) {
            throw new RuntimeException(basename($file) . " has mismatched placeholders for $key");
        }
    }
}
echo 'Validated ' . count($files) . " translation files\n";
