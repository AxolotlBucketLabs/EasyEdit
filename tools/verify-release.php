<?php

declare(strict_types=1);

use platz1de\EasyEdit\utils\RepoDataset;

$root = dirname(__DIR__);
require_once $root . "/src/platz1de/EasyEdit/utils/RepoDataset.php";

function verifyRelease(bool $condition, string $message): void
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

$manifest = yaml_parse_file($root . "/plugin.yml");
verifyRelease(is_array($manifest), "Cannot read plugin.yml");
$version = $manifest["version"] ?? null;
verifyRelease(is_string($version) && preg_match('/^\d+\.\d+\.\d+$/D', $version) === 1, "Invalid plugin version");
verifyRelease(($manifest["name"] ?? null) === "EasyEdit", "Unexpected plugin name");
verifyRelease(($manifest["main"] ?? null) === "platz1de\\EasyEdit\\EasyEdit", "Unexpected plugin entry point");
verifyRelease(isset($manifest["author"]) && is_array($manifest["authors"] ?? null), "Missing author metadata");
$changelog = file_get_contents($root . "/CHANGELOG.md");
verifyRelease($changelog !== false && preg_match('/^## ' . preg_quote($version, '/') . '$/m', str_replace("\r\n", "\n", $changelog)) === 1, "Missing changelog section for $version");
if (getenv("GITHUB_REF_TYPE") === "tag") {
	verifyRelease(getenv("GITHUB_REF_NAME") === "v" . $version, "Release tag must match the plugin version");
}

$data = $root . "/resources/repo/";
$provenance = json_decode((string) file_get_contents($data . "provenance.json"), true, 512, JSON_THROW_ON_ERROR);
foreach (["LICENSE", "NOTICE.md"] as $notice) {
	$expected = $provenance["source"]["files"][$notice] ?? null;
	verifyRelease(is_string($expected) && is_file($data . $notice) && hash_file("sha256", $data . $notice) === $expected, "Data notice differs from its provenance: $notice");
}
$required = ["plugin.yml", "LICENSE", "src/platz1de/EasyEdit/EasyEdit.php", "resources/config.yml", "resources/messages.yml",
	"resources/repo/dataRepo.json", "resources/repo/provenance.json", "resources/repo/LICENSE", "resources/repo/NOTICE.md"];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . "/src", FilesystemIterator::SKIP_DOTS)) as $entry) {
	if ($entry->isFile() && $entry->getExtension() === "php") {
		$path = str_replace("\\", "/", $entry->getPathname());
		$required[] = substr($path, strlen(str_replace("\\", "/", $root)) + 1);
	}
}
foreach (RepoDataset::FILES as $name) {
	$file = $name . ".json";
	$expected = $provenance["outputSha256"][$file] ?? null;
	verifyRelease(is_string($expected) && is_file($data . $file) && hash_file("sha256", $data . $file) === $expected, "Conversion data differs from its provenance: $file");
	$required[] = "resources/repo/" . $file;
}
foreach (glob($root . "/resources/lang/*.yml") ?: [] as $file) {
	$required[] = "resources/lang/" . basename($file);
}
verifyRelease(count($required) > 9, "No language files found");

if (isset($argv[1])) {
	$phar = new Phar($argv[1]);
	verifyRelease(($phar->getSignature()["hash_type"] ?? null) === "SHA-256", "Expected a SHA-256 PHAR signature");
	foreach ($required as $path) {
		verifyRelease(isset($phar[$path]), "Missing packaged file: $path");
		if ($path === "plugin.yml") {
			verifyRelease(yaml_parse($phar[$path]->getContent()) === $manifest, "Packaged manifest differs from source");
		} else {
			$source = file_get_contents($root . "/" . $path);
			verifyRelease($source !== false && str_replace("\r\n", "\n", $phar[$path]->getContent()) === str_replace("\r\n", "\n", $source), "Packaged file differs from source: $path");
		}
	}
	$prefix = "phar://" . str_replace("\\", "/", $phar->getPath()) . "/";
	foreach (new RecursiveIteratorIterator($phar) as $entry) {
		$name = str_replace("\\", "/", $entry->getPathname());
		verifyRelease(str_starts_with($name, $prefix), "Unexpected PHAR entry path");
		$path = substr($name, strlen($prefix));
		verifyRelease(preg_match('~^(?:LICENSE$|plugin\.yml$|src/|resources/)~', $path) === 1 &&
			preg_match('~(?:^|/)(?:\.git|\.env)(?:/|$)~', $path) !== 1 && is_file($root . "/" . $path), "Unexpected packaged file: $path");
	}
}

echo "EasyEdit $version release verification passed" . PHP_EOL;
