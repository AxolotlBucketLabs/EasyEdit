<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\defaults\history\HistoryAccessCommand;
use platz1de\EasyEdit\command\defaults\selection\ExtendCommand;
use platz1de\EasyEdit\command\defaults\selection\MoveCommand;
use platz1de\EasyEdit\command\defaults\selection\ReplaceCommand;
use platz1de\EasyEdit\command\defaults\selection\StackCommand;
use platz1de\EasyEdit\command\defaults\selection\SelectionModeCommand;
use platz1de\EasyEdit\command\defaults\selection\MaskCommand;
use platz1de\EasyEdit\command\defaults\generation\TreeCommand;
use platz1de\EasyEdit\command\defaults\generation\IslandCommand;
use platz1de\EasyEdit\command\defaults\generation\DecorationCommand;
use platz1de\EasyEdit\command\defaults\clipboard\SchematicCommand;
use platz1de\EasyEdit\command\defaults\clipboard\LoadSchematicCommand;
use platz1de\EasyEdit\command\defaults\brush\DrawCommand;
use platz1de\EasyEdit\command\defaults\utility\ClearInventoryCommand;
use platz1de\EasyEdit\command\defaults\utility\DrainCommand;
use platz1de\EasyEdit\command\FlagRemapAlias;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\session\SessionIdentifier;
use platz1de\EasyEdit\utils\ConfigManager;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;

$server = getenv("AXOLOTL_PM_DIR");
if ($server === false || !is_file($server . "/vendor/autoload.php")) {
	throw new RuntimeException("Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies installed");
}
require_once $server . "/vendor/autoload.php";
spl_autoload_register(static function (string $class) use ($server): void {
	$path = str_starts_with($class, "pocketmine\\")
		? $server . "/src/" . str_replace("\\", "/", substr($class, strlen("pocketmine\\"))) . ".php"
		: dirname(__DIR__) . "/src/" . str_replace("\\", "/", $class) . ".php";
	if (is_file($path)) {
		require_once $path;
	}
});

foreach ((new ReflectionClass(KnownPermissions::class))->getConstants() as $permission) {
	PermissionManager::getInstance()->addPermission(new Permission($permission));
}
// Command constructors read this setting after the plugin loads its configuration.
(new ReflectionProperty(ConfigManager::class, "builderToolsCompatibility"))->setValue(null, false);
$session = new Session(new SessionIdentifier(true, "Test"));
$cases = [
	[new MoveCommand(), ["count" => AvailableCommandsPacket::ARG_TYPE_INT]],
	[new StackCommand(), ["count" => AvailableCommandsPacket::ARG_TYPE_INT]],
	[new ExtendCommand(), ["count" => AvailableCommandsPacket::ARG_TYPE_INT]],
	[new HistoryAccessCommand(true), ["count" => AvailableCommandsPacket::ARG_TYPE_INT]],
	[new HistoryAccessCommand(false), ["count" => AvailableCommandsPacket::ARG_TYPE_INT]],
	[new ReplaceCommand(), ["block" => AvailableCommandsPacket::ARG_TYPE_STRING, "pattern" => AvailableCommandsPacket::ARG_TYPE_STRING]]
];
$commands = [];
foreach ($cases as [$command, $expected]) {
	$data = new CommandData($command->getLabel(), "Test", 0, CommandPermissions::NORMAL, null, $command->getCompletionOverloads($session), []);
	$commands[] = $data;
	$packet = AvailableCommandsPacketAssembler::assemble([$data], [], []);
	$decoded = AvailableCommandsPacketDisassembler::disassemble($packet)->commandData[0];
	$found = false;
	foreach ($decoded->getOverloads() as $overload) {
		$parameters = $overload->getParameters();
		$matches = true;
		foreach ($expected as $name => $type) {
			$present = false;
			foreach ($parameters as $parameter) {
				if ($parameter->paramName === $name && $parameter->paramType === $type) {
					$present = true;
				}
			}
			$matches = $matches && $present;
		}
		$found = $found || $matches;
	}
	if (!$found) {
		throw new RuntimeException("Missing positional completion for " . $command->getLabel());
	}
	if ($command instanceof MoveCommand || $command instanceof StackCommand || $command instanceof ExtendCommand) {
		$directions = $decoded->getOverloads()[0]->getParameters()[0]->enum?->getValues();
		if ($directions === null || !in_array("north", $directions, true) || !in_array("down", $directions, true)) {
			throw new RuntimeException("Missing direction suggestions for " . $command->getLabel());
		}
	}
	if ($command instanceof ExtendCommand) {
		$vertical = $decoded->getOverloads()[2]->getParameters()[0]->enum?->getValues();
		if ($vertical !== ["vertical", "vert"]) {
			throw new RuntimeException("Missing vertical extension suggestion");
		}
	}
}
$packet = AvailableCommandsPacketAssembler::assemble($commands, [], []);
if (count(AvailableCommandsPacketDisassembler::disassemble($packet)->commandData) !== count($commands)) {
	throw new RuntimeException("Combined command suggestions did not survive protocol assembly");
}

$choices = [
	[new SelectionModeCommand(), "mode", ["cuboid", "extend", "poly"]],
	[new MaskCommand(), "action", ["clear"]],
	[new TreeCommand(), "type", ["oak", "birch", "jungle", "spruce"]],
	[new SchematicCommand(), "action", ["load", "create", "paste"]],
	[new DrawCommand(), "shape", ["cube", "sphere", "cylinder", "hcube", "hsphere", "hcylinder"]],
	[new ClearInventoryCommand(), "confirmation", ["confirm"]],
	[new DrainCommand(), "mode", ["selection", "connected"]]
];
foreach ($choices as [$command, $name, $values]) {
	$found = false;
	foreach ($command->getCompletionOverloads($session) as $overload) {
		foreach ($overload->getParameters() as $parameter) {
			if ($parameter->paramName === $name && $parameter->enum?->getValues() === $values) {
				$found = true;
			}
		}
	}
	if (!$found) {
		throw new RuntimeException("Missing choices for " . $command->getLabel());
	}
}
foreach ([[new IslandCommand(), ["radius", "depth", "seed"]], [new DecorationCommand(), ["block", "radius", "density", "seed"]], [new LoadSchematicCommand(), ["schematic"]]] as [$command, $names]) {
	$parameters = $command->getCompletionOverloads($session)[0]->getParameters();
	if (array_map(static fn($parameter): string => $parameter->paramName, $parameters) !== $names) {
		throw new RuntimeException("Missing parameters for " . $command->getLabel());
	}
}
$alias = new FlagRemapAlias(new StackCommand(), new SingularCommandFlag("insert"), "/istack");
foreach ($alias->getCompletionOverloads($session) as $overload) {
	foreach ($overload->getParameters() as $parameter) {
		if ($parameter->paramName === "flag" && in_array("--insert", $parameter->enum?->getValues() ?? [], true)) {
			throw new RuntimeException("Alias suggests an already fixed flag");
		}
	}
}
echo "Positional command completion passed" . PHP_EOL;
