<?php

declare(strict_types=1);

namespace platz1de\EasyEdit\command\flags;

use platz1de\EasyEdit\command\exception\InvalidUsageException;

final class NumericArgument
{
	public static function parseFloat(string $argument): float
	{
		if (!is_numeric($argument) || !is_finite((float) $argument)) {
			throw new InvalidUsageException();
		}
		return (float) $argument;
	}

	public static function parseInt(string $argument): int
	{
		if (!is_numeric($argument)) {
			throw new InvalidUsageException();
		}
		$literal = trim($argument);
		if (preg_match('/^[+-]?[0-9]+$/D', $literal) === 1) {
			$negative = $literal[0] === '-';
			$digits = ltrim($literal, '+-0');
			$limit = $negative ? substr((string) PHP_INT_MIN, 1) : (string) PHP_INT_MAX;
			if (strlen($digits) > strlen($limit) || strlen($digits) === strlen($limit) && strcmp($digits, $limit) > 0) {
				throw new InvalidUsageException();
			}
			return (int) $literal;
		}
		$value = self::parseFloat($argument);
		// The positive float representation of PHP_INT_MAX rounds up to 2^63.
		if ($value < (float) PHP_INT_MIN || $value >= (float) PHP_INT_MAX || floor($value) !== $value) {
			throw new InvalidUsageException();
		}
		return (int) $value;
	}
}
