<?php

namespace platz1de\EasyEdit\command\exception;

use platz1de\EasyEdit\command\EasyEditCommand;
use platz1de\EasyEdit\session\Session;

class MaskUnsupportedException extends CommandException
{
	public function sendWarning(Session $session, EasyEditCommand $command): void
	{
		$session->sendMessage("mask-unsupported");
	}
}
