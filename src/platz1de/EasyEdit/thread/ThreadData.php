<?php

namespace platz1de\EasyEdit\thread;

use platz1de\EasyEdit\result\TaskResult;
use platz1de\EasyEdit\session\SessionIdentifier;
use platz1de\EasyEdit\task\ExecutableTask;

/**
 * @internal
 */
class ThreadData
{
	/**
	 * @var ExecutableTask<*>[]
	 */
	private static array $tasks = [];
	private static bool $stop = false;
	private static ?SessionIdentifier $reason = null;

	/**
	 * @return ExecutableTask<*>|null
	 */
	public static function getNextTask(): ?ExecutableTask
	{
		return array_shift(self::$tasks);
	}

	/**
	 * @return int
	 */
	public static function getQueueLength(): int
	{
		return count(self::$tasks);
	}

	/**
	 * @param ExecutableTask<*> $task
	 */
	public static function addTask(ExecutableTask $task): void
	{
		self::$tasks[] = $task;
	}

	public static function requirePause(SessionIdentifier $identifier): void
	{
		self::$stop = true;
		self::$reason = $identifier;
	}

	/**
	 * @return bool
	 */
	public static function requiresCancel(): bool
	{
		return self::$stop;
	}

	public static function clear(): void
	{
		self::$stop = false;
		self::$reason = null;
	}

	/**
	 * @return SessionIdentifier
	 */
	public static function getCancelReason(): SessionIdentifier
	{
		// A killed worker can observe shutdown before it receives a cancellation reason.
		return self::$reason ?? SessionIdentifier::internal("Thread shutdown");
	}
}
