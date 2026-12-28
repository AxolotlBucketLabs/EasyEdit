<?php

namespace platz1de\EasyEdit\command\flags;

use platz1de\EasyEdit\session\Session;

/**
 * @extends ValuedCommandFlag<int>
 */
class IntegerCommandFlag extends ValuedCommandFlag
{
	/**
	 * @param Session         $session
	 * @param string          $argument
	 * @return IntegerCommandFlag
	 */
	public function parseArgument(Session $session, string $argument): self
	{
		$this->setArgument(NumericArgument::parseInt($argument));
		return $this;
	}
}
