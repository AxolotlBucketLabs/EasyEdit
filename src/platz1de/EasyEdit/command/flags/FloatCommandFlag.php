<?php

namespace platz1de\EasyEdit\command\flags;

use platz1de\EasyEdit\session\Session;

/**
 * @extends ValuedCommandFlag<float>
 */
class FloatCommandFlag extends ValuedCommandFlag
{
	/**
	 * @param Session         $session
	 * @param string          $argument
	 * @return FloatCommandFlag
	 */
	public function parseArgument(Session $session, string $argument): self
	{
		$this->setArgument(NumericArgument::parseFloat($argument));
		return $this;
	}
}
