<?php

namespace platz1de\EasyEdit\command\defaults\selection;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\FlagArgumentParser;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\StringCommandFlag;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\BiomeTask;
use pocketmine\world\biome\Biome;
use pocketmine\world\biome\BiomeRegistry;
use pocketmine\world\biome\UnknownBiome;

class BiomeCommand extends EasyEditCommand
{
    use FlagArgumentParser;

    public function __construct()
    {
        parent::__construct('/biome', [KnownPermissions::PERMISSION_EDIT]);
        $this->flagOrder = ['biome' => true];
    }

    public function process(Session $session, CommandFlagCollection $flags): void
    {
        $value = $flags->getStringFlag('biome');
        if (!ctype_digit($value) || (int) $value >= Biome::MAX_BIOMES
            || BiomeRegistry::getInstance()->getBiome((int) $value) instanceof UnknownBiome) {
            throw new InvalidUsageException();
        }
        $session->runEditTask('biomes-set', new BiomeTask($session->getSelection(), (int) $value));
    }

    /** @return CommandFlag[] */
    public function getKnownFlags(Session $session): array
    {
        return ['biome' => new StringCommandFlag('biome')];
    }
}
