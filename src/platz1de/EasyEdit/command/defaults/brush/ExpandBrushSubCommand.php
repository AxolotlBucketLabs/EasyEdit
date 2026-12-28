<?php

namespace platz1de\EasyEdit\command\defaults\brush;

use platz1de\EasyEdit\brush\BrushHandler;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\session\Session;
use pocketmine\nbt\tag\CompoundTag;

class ExpandBrushSubCommand extends BrushSubCommand
{
    public function __construct(private bool $down = false)
    {
        parent::__construct([$down ? 'expand-down' : 'expand'], ['size' => false]);
    }

    protected function applyBrushNbt(CompoundTag $nbt, CommandFlagCollection $flags): void
    {
        $size = $flags->getIntFlag('size');
        if ($size < 1 || $size > 64) {
            throw new InvalidUsageException();
        }
        $nbt->setString('brushType', BrushHandler::identifierToName($this->down ? BrushHandler::BRUSH_EXPAND_DOWN : BrushHandler::BRUSH_EXPAND_UP));
        $nbt->setInt('brushSize', $size);
    }

    /** @return CommandFlag[] */
    public function getKnownFlags(Session $session): array
    {
        return ['size' => IntegerCommandFlag::default(5, 'size', ['radius', 'rad'], 's')];
    }
}
