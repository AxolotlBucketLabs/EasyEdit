<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\CommandCompletion;
use platz1de\EasyEdit\command\flags\FacingCommandFlag;
use platz1de\EasyEdit\command\flags\FloatCommandFlag;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;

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

$overloads = CommandCompletion::build(["radius" => true, "direction" => false], [
	"radius" => new FloatCommandFlag("radius", ["rad"], "r"),
	"direction" => new FacingCommandFlag("direction", ["dir"], "d"),
	"hollow" => new SingularCommandFlag("hollow", [], "h")
]);
$other = CommandCompletion::build([], [
	"radius" => new FloatCommandFlag("radius", ["rad"], "r"),
	"radius-alt" => new FloatCommandFlag("radius-alt", [], "r")
]);
if ($overloads[1]->getParameters()[0]->enum !== $other[1]->getParameters()[0]->enum ||
	$other[1]->getParameters()[0]->enum === $other[2]->getParameters()[0]->enum) {
	throw new RuntimeException("Flag enums were not shared by alias set");
}
$command = new CommandData("/test", "Test", 0, CommandPermissions::NORMAL, null, $overloads, []);
$packet = AvailableCommandsPacketAssembler::assemble([$command], [], []);
$decoded = AvailableCommandsPacketDisassembler::disassemble($packet)->commandData[0]->getOverloads();
if (count($decoded) !== 5 ||
	count($decoded[0]->getParameters()) !== 2 ||
	!$decoded[0]->getParameters()[1]->isOptional ||
	$decoded[0]->getParameters()[1]->enum?->getValues() !== ["north", "south", "east", "west", "up", "down", "n", "s", "e", "w", "u", "d", "x", "y", "z"] ||
	$decoded[1]->getParameters()[0]->enum?->getValues() !== ["--radius", "-r", "--rad"] ||
	count($decoded[3]->getParameters()) !== 1) {
	throw new RuntimeException("Command completion did not survive protocol assembly");
}
echo "Command completion protocol round trip passed" . PHP_EOL;
