<?php

namespace platz1de\EasyEdit\command\defaults\brush;

use platz1de\EasyEdit\brush\BrushHandler;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\session\Session;
use pocketmine\nbt\tag\CompoundTag;

class FaceSmoothBrushSubCommand extends BrushSubCommand
{
    public function __construct(private bool $down = false)
    {
        parent::__construct([$down ? 'smooth-bottom' : 'smooth-top'], ['size' => false]);
    }

    protected function applyBrushNbt(CompoundTag $nbt, CommandFlagCollection $flags): void
    {
        $size = $flags->getIntFlag('size');
        if ($size < 1 || $size > 16) {
            throw new InvalidUsageException();
        }
        $nbt->setString('brushType', BrushHandler::identifierToName($this->down ? BrushHandler::BRUSH_SMOOTH_BOTTOM : BrushHandler::BRUSH_SMOOTH_TOP));
        $nbt->setInt('brushSize', $size);
    }

    /** @return CommandFlag[] */
    public function getKnownFlags(Session $session): array
    {
        return ['size' => IntegerCommandFlag::default(5, 'size', ['radius', 'rad'], 's')];
    }
}
