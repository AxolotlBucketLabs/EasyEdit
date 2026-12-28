<?php

namespace platz1de\EasyEdit\command\defaults\selection;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\FlagArgumentParser;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\ChunkBounds;
use platz1de\EasyEdit\session\Session;

class ChunkCommand extends EasyEditCommand
{
    use FlagArgumentParser;

    public function __construct()
    {
        parent::__construct("/chunk", [KnownPermissions::PERMISSION_SELECT]);
    }

    public function process(Session $session, CommandFlagCollection $flags): void
    {
        if ($flags->hasFlag("selection")) {
            $selection = $session->getSelection();
            $world = $selection->getWorldName();
            $first = $selection->getPos1();
            $second = $selection->getPos2();
        } else {
            $position = $session->asPlayer()->getPosition();
            $world = $position->getWorld()->getFolderName();
            $first = $second = BlockVector::fromVector($position);
        }
        [$min, $max] = ChunkBounds::cover($first, $second);
        $session->selectCuboid($world, $min, $max);
    }

    /** @return CommandFlag[] */
    public function getKnownFlags(Session $session): array
    {
        return ["selection" => new SingularCommandFlag("selection", [], "s")];
    }
}
