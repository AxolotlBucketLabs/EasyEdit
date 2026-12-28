<?php

declare(strict_types=1);

$resources = dirname(__DIR__) . '/resources';
$defaults = yaml_parse_file($resources . '/messages.yml');
if (!is_array($defaults)) {
    throw new RuntimeException('Could not read default messages');
}
unset($defaults['message-version']);

$commands = ['pos1', 'pos2', 'undo', 'redo', 'center', 'walls', 'sides',
    'cut', 'insert', 'merge', 'rpaste', 'istack', 'hsphere', 'hcylinder', 'hcube'];
$commandDirectory = dirname(__DIR__) . '/src/platz1de/EasyEdit/command/defaults';
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($commandDirectory));
foreach ($files as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $source = file_get_contents($file->getPathname());
    if ($source === false) {
        throw new RuntimeException('Could not read ' . $file->getPathname());
    }
    // Commands with dynamically constructed names are listed above.
    preg_match_all('~parent::__construct\\(\\s*["\']/(?<name>[a-z][a-z0-9-]*)["\']~', $source, $matches);
    array_push($commands, ...$matches['name']);
}
foreach (array_unique($commands) as $command) {
    foreach (['description', 'usage'] as $field) {
        if (!array_key_exists("command-$command-$field", $defaults)) {
            throw new RuntimeException("Missing command-$command-$field in default messages");
        }
    }
}

$placeholders = static function (string|array $value): array {
    $text = is_array($value) ? implode("\n", $value) : $value;
    preg_match_all('/\{[a-zA-Z0-9_-]+\}/', $text, $matches);
    $tokens = $matches[0];
    sort($tokens);
    return $tokens;
};

$literals = static function (string|array $value, string $pattern): array {
    $text = is_array($value) ? implode("\n", $value) : $value;
    preg_match_all($pattern, $text, $matches);
    return $matches[0];
};

$files = glob($resources . '/lang/*.yml');
if ($files === false || $files === []) {
    throw new RuntimeException('No translations found');
}
foreach ($files as $file) {
    $contents = file_get_contents($file);
    if ($contents === false || preg_match('//u', $contents) !== 1 || str_starts_with($contents, "\xEF\xBB\xBF")) {
        throw new RuntimeException(basename($file) . ' must be UTF-8 without a byte order mark');
    }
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
        $formatCodes = '/§[0-9a-fk-or]/i';
        if ($literals($default, $formatCodes) !== $literals($messages[$key], $formatCodes)) {
            throw new RuntimeException(basename($file) . " has mismatched formatting codes for $key");
        }
        if (str_ends_with($key, '-usage')) {
            $commandTokens = '~//[a-z][a-z0-9-]*|(?<!\S)(?:--[a-z][a-z0-9-]*|-[a-z])(?=\s|$)~i';
            if ($literals($default, $commandTokens) !== $literals($messages[$key], $commandTokens)) {
                throw new RuntimeException(basename($file) . " has mismatched command names or flags for $key");
            }
        }
    }
}
echo 'Validated ' . count($files) . " translation files\n";
