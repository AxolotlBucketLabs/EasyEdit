<?php

namespace platz1de\EasyEdit\thread\input;

use platz1de\EasyEdit\thread\EditThread;
use platz1de\EasyEdit\thread\block\BlockInputData;
use platz1de\EasyEdit\thread\input\task\CancelTaskData;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use platz1de\EasyEdit\thread\input\task\InsertStorageTask;
use UnexpectedValueException;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;

abstract class InputData
{
	protected function __construct() { }

	protected function send(): void
	{
		EditThread::getInstance()->sendToThread($this);
	}

	abstract public function handle(): void;

	/**
	 * @param ExtendedBinaryStream $stream
	 */
	abstract public function putData(ExtendedBinaryStream $stream): void;

	/**
	 * @param ExtendedBinaryStream $stream
	 */
	abstract public function parseData(ExtendedBinaryStream $stream): void;

	/**
	 * @return string
	 */
	public function fastSerialize(): string
	{
		$stream = new ExtendedBinaryStream();
		$stream->putString(static::class);
		$this->putData($stream);
		return $stream->getBuffer();
	}

	/**
	 * @param string $data
	 * @return InputData
	 */
	public static function fastDeserialize(string $data): InputData
	{
		$stream = new ExtendedBinaryStream($data);
		$type = $stream->getString();
		$data = match ($type) {
			BlockInputData::class => new BlockInputData(),
			ChunkInputData::class => new ChunkInputData(),
			ConfigInputData::class => new ConfigInputData(),
			MessageInputData::class => new MessageInputData(),
			TaskInputData::class => new TaskInputData(),
			CancelTaskData::class => new CancelTaskData(),
			CleanStorageTask::class => new CleanStorageTask(),
			InsertStorageTask::class => new InsertStorageTask(),
			default => throw new UnexpectedValueException("Unknown input data type $type")
		};
		$data->parseData($stream);
		return $data;
	}
}