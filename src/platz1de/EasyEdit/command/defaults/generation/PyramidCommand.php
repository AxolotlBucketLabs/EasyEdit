<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\defaults\generation;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\FlagArgumentParser;
use platz1de\EasyEdit\command\flags\CommandFlag;
use platz1de\EasyEdit\command\flags\CommandFlagCollection;
use platz1de\EasyEdit\command\flags\FloatCommandFlag;
use platz1de\EasyEdit\command\flags\IntegerCommandFlag;
use platz1de\EasyEdit\command\flags\PatternCommandFlag;
use platz1de\EasyEdit\command\flags\SingularCommandFlag;
use platz1de\EasyEdit\command\KnownPermissions;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\pattern\logic\selection\SidesPattern;
use platz1de\EasyEdit\selection\Pyramid;
use platz1de\EasyEdit\session\Session;
use platz1de\EasyEdit\task\editing\SetTask;

class PyramidCommand extends EasyEditCommand
{
	use FlagArgumentParser;

	public function __construct()
	{
		parent::__construct("/pyramid", [KnownPermissions::PERMISSION_GENERATE, KnownPermissions::PERMISSION_EDIT]);
		$this->flagOrder = ["size" => true, "pattern" => true, "height" => false];
	}

	public function process(Session $session, CommandFlagCollection $flags): void
	{
		if (!$this->testPermission($session->asPlayer(), KnownPermissions::PERMISSION_EDIT)
			|| !$this->testPermission($session->asPlayer(), KnownPermissions::PERMISSION_GENERATE)) {
			return;
		}
		$size = $flags->getIntFlag("size");
		$height = $flags->hasFlag("height") ? $flags->getIntFlag("height") : $size + 1;
		if ($size < 1 || $size > 64 || $height < 1 || $height > 128) {
			throw new InvalidUsageException();
		}
		$pattern = $flags->getPatternFlag("pattern");
		if ($flags->hasFlag("hollow")) {
			$pattern = new SidesPattern($flags->getFloatFlag("thickness"), [$pattern]);
		}
		$player = $session->asPlayer();
		$selection = new Pyramid($player->getWorld()->getFolderName(), OffGridBlockVector::fromVector($player->getPosition()), $size, $height);
		$session->runSettingTask(new SetTask($selection, $pattern));
	}

	/** @return CommandFlag[] */
	public function getKnownFlags(Session $session): array
	{
		return [
			"size" => new IntegerCommandFlag("size", ["radius"], "s"),
			"pattern" => new PatternCommandFlag("pattern", [], "p"),
			"height" => new IntegerCommandFlag("height", [], "y"),
			"hollow" => new SingularCommandFlag("hollow", [], "h"),
			"thickness" => FloatCommandFlag::default(1.0, "thickness", ["thick"], "t")
		];
	}
}
