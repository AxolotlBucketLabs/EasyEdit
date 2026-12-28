<?php

declare(strict_types=1);

use platz1de\EasyEdit\command\defaults\brush\DrawCommand;

return static function ($agent, array $params): bool {
	$map = $agent->getServer()->getCommandMap();
	$command = $map->getCommand("/draw");
	if ($command === null || $command instanceof DrawCommand || !str_contains(get_class($command), "Command@anonymous")) {
		throw new RuntimeException("The existing command lost its label");
	}
	if (!$map->getCommand("easyedit:/draw") instanceof DrawCommand) {
		throw new RuntimeException("EasyEdit's namespaced command is unavailable");
	}
	return true;
};
