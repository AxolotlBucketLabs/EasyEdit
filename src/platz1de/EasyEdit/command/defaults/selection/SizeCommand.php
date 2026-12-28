<?php

namespace platz1de\EasyEdit\command\defaults\selection;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\FlagArgumentParser;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\result\CountingTaskResult;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\CountTask;
use platz1de\EasyEdit\utils\MixedUtils;

class SizeCommand extends EasyEditCommand
{
    use FlagArgumentParser;

    public function __construct()
    {
        parent::__construct("/size", [KnownPermissions::PERMISSION_SELECT]);
    }

    public function process(Session $session, CommandFlagCollection $flags): void
    {
        $selection = $session->getSelection();
		$min = $selection->getPos1();
		$max = $selection->getPos2();
		$x = $max->x - $min->x + 1;
		$y = $max->y - $min->y + 1;
		$z = $max->z - $min->z + 1;
        $arguments = [
            "{world}" => $selection->getWorldName(),
			"{x}" => (string) $x,
			"{y}" => (string) $y,
			"{z}" => (string) $z,
			"{volume}" => MixedUtils::humanReadable($x * $y * $z)
        ];
        if (!$flags->hasFlag("count")) {
            $session->sendMessage("selection-size", $arguments);
            return;
        }
        $session->runTask(new CountTask($selection))->onSuccess(function (CountingTaskResult $result) use ($session, $arguments): void {
            $arguments["{count}"] = MixedUtils::humanReadable(array_sum($result->getBlocks()));
            $session->sendMessage("selection-size-counted", $arguments);
        });
    }

    /** @return CommandFlag[] */
    public function getKnownFlags(Session $session): array
    {
        return ["count" => new SingularCommandFlag("count", [], "c")];
    }
}
