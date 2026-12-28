<?php

namespace platz1de\EasyEdit\command\flags;

use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\math\OffGridBlockVector;
use platz1de\EasyEdit\session\Session;
use pocketmine\utils\Limits;
use pocketmine\world\World;

/**
 * @extends ValuedCommandFlag<OffGridBlockVector>
 */
class VectorCommandFlag extends ValuedCommandFlag
{
	/**
	 * @param Session         $session
	 * @param string          $argument
	 * @return VectorCommandFlag
	 */
	public function parseArgument(Session $session, string $argument): self
	{
		$vector = explode(",", $argument);
		if (count($vector) !== 3) {
			throw new InvalidUsageException();
		}
		$parsed = new OffGridBlockVector(
			NumericArgument::parseInt($vector[0]),
			NumericArgument::parseInt($vector[1]),
			NumericArgument::parseInt($vector[2])
		);
		$width = Limits::INT32_MAX - Limits::INT32_MIN;
		$height = World::Y_MAX - 1 - World::Y_MIN;
		if ($parsed->x < -$width || $parsed->x > $width || $parsed->z < -$width || $parsed->z > $width
			|| $parsed->y < -$height || $parsed->y > $height) {
			throw new InvalidUsageException();
		}
		$this->setArgument($parsed);
		return $this;
	}
}
