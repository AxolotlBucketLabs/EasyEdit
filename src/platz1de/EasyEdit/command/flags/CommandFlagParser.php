<?php

namespace platz1de\EasyEdit\command\flags;

use platz1de\EasyEdit\command\CommandExecutor;
use platz1de\EasyEdit\command\exception\InvalidUsageException;
use platz1de\EasyEdit\command\exception\UnknownFlagException;
use platz1de\EasyEdit\session\Session;

class CommandFlagParser
{
	/**
	 * @param CommandExecutor $command
	 * @param string[]        $args
	 * @param Session         $session
	 * @return CommandFlagCollection
	 */
	public static function parseFlags(CommandExecutor $command, array $args, Session $session): CommandFlagCollection
	{
		$known = $command->getKnownFlags($session);
		$ids = [];
		foreach ($known as $flag) {
			foreach ($flag->getAliases() as $alias) {
				$known[$alias] = $flag;
			}
			$ids[$flag->getId()] = $flag;
		}
		$skip = false;
		$flags = new CommandFlagCollection();
		$legacy = [];
		foreach ($args as $i => $arg) {
			if ($skip) {
				if (str_starts_with($arg, "-") && !self::isNegativeNumberOrVector($arg)) {
					throw new InvalidUsageException();
				}
				$skip = false;
				continue;
			}
			if (str_starts_with($arg, "-")) {
				if (self::isNegativeNumberOrVector($arg)) {
					$legacy[] = $arg;
					continue; //Negative numbers are not flags
				}
				if (str_starts_with($arg, "--")) {
					$name = strtolower(substr($arg, 2));
					if (!isset($known[$name])) {
						throw new UnknownFlagException(substr($arg, 2));
					}
					$flag = $known[$name];
					if ($flags->hasFlag($flag->getName())) {
						throw new InvalidUsageException();
					}
					if (self::checkFlagArgument($flag, $args, $i)) {
						$flag->parseArgument($session, $args[$i + 1]);
						$skip = true;
					}
					$flags->addFlag($flag);
				} else {
					if ($arg === "-") {
						throw new UnknownFlagException("");
					}
					$list = str_split(strtolower(substr($arg, 1)));
					foreach ($list as $key => $f) {
						if (!isset($ids[$f])) {
							throw new UnknownFlagException(substr($arg, 2));
						}
						$flag = $ids[$f];
						if ($flags->hasFlag($flag->getName())) {
							throw new InvalidUsageException();
						}
						if (self::checkFlagArgument($flag, $args, $i)) {
							if ($key !== array_key_last($list)) {
								throw new InvalidUsageException();
							}
							$flag->parseArgument($session, $args[$i + 1]);
							$skip = true;
						}
						$flags->addFlag($flag);
					}
				}
			} else {
				$legacy[] = $arg;
			}
		}
		foreach ($command->parseArguments($flags, $session, $legacy) as $flag) {
			$flags->addFlag($flag);
		}
		return $flags;
	}

	private static function isNegativeNumberOrVector(string $argument): bool
	{
		if (is_numeric($argument)) {
			return true;
		}
		$parts = explode(",", $argument);
		return count($parts) === 3 && is_numeric($parts[0]) && is_numeric($parts[1]) && is_numeric($parts[2]);
	}

	/**
	 * @param CommandFlag     $flag
	 * @param string[]        $args
	 * @param int             $i
	 * @return bool
	 */
	private static function checkFlagArgument(CommandFlag $flag, array $args, int $i): bool
	{
		if ($flag->needsArgument()) {
			if (isset($args[$i + 1])) {
				return true;
			}

			throw new InvalidUsageException();
		}

		return false;
	}
}
