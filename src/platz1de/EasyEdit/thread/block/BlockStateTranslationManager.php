<?php

namespace platz1de\EasyEdit\thread\block;

use InvalidArgumentException;
use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\task\CancelException;
use platz1de\EasyEdit\thread\EditThread;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\utils\HorizontalConnectable;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\BlockStateDeserializeException;
use pocketmine\data\bedrock\block\BlockStateSerializeException;
use pocketmine\data\bedrock\block\convert\UnsupportedBlockStateException;
use pocketmine\math\Axis;
use pocketmine\math\Facing;
use pocketmine\world\format\io\GlobalBlockStateHandlers;

/**
 * This class handles all block state translations needed by the EditThread
 * We can't expect plugins to properly register their block states to custom threads
 * So we just get them from the main thread (which is a bit slower, but only needed for a few tasks)
 */
class BlockStateTranslationManager
{
	private static ?BlockInputData $request;

	public const ROTATE_CONNECTIONS = -1;

	/**
	 * @param BlockStateData[] $states
	 * @param bool             $suppress Suppress invalid block state exceptions
	 * @param bool             $full Return full block state data
	 * @return array<int, int>
	 * @throws CancelException
	 */
	public static function requestRuntimeId(array $states, bool $suppress = false, bool $full = false): array
	{
		self::$request = null;
		EditThread::getInstance()->sendOutput(new BlockRequestData($states, true, $suppress, $full));
		while (self::waitingForResponse()) {
			EditThread::getInstance()->waitForData();
		}
		$request = self::takeResponse();
		if (!$request->isRuntime()) {
			throw new BlockStateSerializeException("Expected runtime id, got block state");
		}
		$res = [];
		foreach ($request->getStates() as $key => $state) {
			if (!is_int($key) || !is_int($state)) {
				throw new BlockStateSerializeException("Invalid runtime ID response");
			}
			$res[$key] = $state;
		}
		return $res;
	}

	/**
	 * @param int[] $ids
	 * @return array<int, BlockStateData>
	 * @throws CancelException
	 */
	public static function requestBlockState(array $ids): array
	{
		self::$request = null;
		EditThread::getInstance()->sendOutput(new BlockRequestData($ids, false));
		while (self::waitingForResponse()) {
			EditThread::getInstance()->waitForData();
		}
		$request = self::takeResponse();
		if ($request->isRuntime()) {
			throw new BlockStateSerializeException("Expected block state, got runtime id");
		}
		$res = [];
		foreach ($request->getStates() as $key => $state) {
			if (!is_int($key) || !$state instanceof BlockStateData) {
				throw new BlockStateSerializeException("Invalid block state response");
			}
			$res[$key] = $state;
		}
		return $res;
	}

	/**
	 * Transform connection flags using runtime states, since Bedrock serialization
	 * can omit them for fences and other horizontally connected blocks.
	 *
	 * @param int[] $ids
	 * @return array<int, int>
	 * @throws CancelException
	 */
	public static function requestConnections(array $ids, int $transform): array
	{
		if (!in_array($transform, [self::ROTATE_CONNECTIONS, Axis::X, Axis::Y, Axis::Z], true)) {
			throw new InvalidArgumentException("Invalid connection transform");
		}
		if ($ids === []) {
			return [];
		}
		self::$request = null;
		EditThread::getInstance()->sendOutput(new BlockRequestData(array_combine($ids, $ids), false, false, false, $transform));
		while (self::waitingForResponse()) {
			EditThread::getInstance()->waitForData();
		}
		$request = self::takeResponse();
		if (!$request->isRuntime()) {
			throw new BlockStateSerializeException("Expected runtime IDs, got block states");
		}
		$result = [];
		foreach ($request->getStates() as $key => $state) {
			if (!is_int($key) || !is_int($state)) {
				throw new BlockStateSerializeException("Invalid connection transform response");
			}
			$result[$key] = $state;
		}
		return $result;
	}

	private static function takeResponse(): BlockInputData
	{
		$request = self::$request ?? throw new BlockStateSerializeException("Missing block state response");
		self::$request = null;
		return $request;
	}

	public static function handleBlockResponse(BlockInputData $input): void
	{
		self::$request = $input;
	}

	/**
	 * Thanks for being stupid phpstan
	 */
	private static function waitingForResponse(): bool
	{
		return self::$request === null;
	}

	private const MAX_PER_TICK = 250;
	private static bool $isRunning = false;
	/**
	 * @var BlockStateData[]|int[]
	 */
	private static ?array $missing;
	/**
	 * @var BlockStateData[]|int[]
	 */
	private static array $done;
	private static bool $toRuntime;
	private static bool $suppress;
	private static ?int $connectionTransform;

	/**
	 * @param BlockStateData[]|int[] $states
	 * @param bool                   $type Whether to convert to runtime or block state
	 */
	public static function handleStateToRuntime(array $states, bool $type, bool $suppress, bool $full, ?int $connectionTransform = null): void
	{
		if (self::$isRunning) { //probably from a request before the thread crashed
			EasyEdit::getInstance()->getLogger()->warning("BlockStateTranslationManager is already running");
		}
		if ($full && $states !== []) {
			throw new InvalidArgumentException("Full block state data can only be requested for empty states");
		}
		self::$toRuntime = $connectionTransform !== null || $type;
		self::$connectionTransform = $connectionTransform;
		self::$suppress = $suppress;
		self::$missing = $full ? null : $states;
		self::$done = [];

		self::$isRunning = true;
	}

	public static function tick(): void
	{
		if (!self::$isRunning) {
			return;
		}

		if (self::$missing === null) {
			self::$isRunning = false;
			BlockInputData::from(array_keys(RuntimeBlockStateRegistry::getInstance()->getAllKnownStates()), self::$toRuntime);
			return;
		}

		$done = 0;
		foreach (self::$missing as $key => $state) {
			if ($done++ > self::MAX_PER_TICK) {
				break;
			}

			if (self::$connectionTransform !== null) {
				if (!is_int($state)) {
					throw new InvalidArgumentException("Expected a runtime block state ID");
				}
				$block = RuntimeBlockStateRegistry::getInstance()->fromStateId($state);
				if ($block instanceof HorizontalConnectable) {
					$connections = [];
					foreach (Facing::HORIZONTAL as $face) {
						$connections[$face] = $block->isConnectedAt($face);
					}
					foreach ($connections as $face => $connected) {
						$target = match (self::$connectionTransform) {
							self::ROTATE_CONNECTIONS => match ($face) {
								Facing::NORTH => Facing::EAST, Facing::EAST => Facing::SOUTH,
								Facing::SOUTH => Facing::WEST, Facing::WEST => Facing::NORTH,
							},
							Axis::X => $face === Facing::EAST || $face === Facing::WEST ? Facing::opposite($face) : $face,
							Axis::Y => $face,
							Axis::Z => $face === Facing::NORTH || $face === Facing::SOUTH ? Facing::opposite($face) : $face,
							default => throw new InvalidArgumentException("Invalid connection transform")
						};
						$block->setConnectedAt($target, $connected);
					}
					self::$done[$key] = $block->getStateId();
				}
			} elseif (self::$toRuntime) {
				/** @var BlockStateData $state */
				try {
					$state = GlobalBlockStateHandlers::getUpgrader()->getBlockStateUpgrader()->upgrade($state);
					self::$done[$key] = GlobalBlockStateHandlers::getDeserializer()->deserialize($state);
				} catch (UnsupportedBlockStateException|BlockStateDeserializeException $e) {
					if (!self::$suppress) {
						EditThread::getInstance()->debug($e->getMessage());
					}
					self::$done[$key] = GlobalBlockStateHandlers::getDeserializer()->deserialize(GlobalBlockStateHandlers::getUnknownBlockStateData());
				}
			} else {
				/** @var int $state */
				try {
					self::$done[$key] = GlobalBlockStateHandlers::getSerializer()->serialize($state);
				} catch (BlockStateSerializeException $e) {
					if (!self::$suppress) {
						EditThread::getInstance()->debug($e->getMessage());
					}
					self::$done[$key] = GlobalBlockStateHandlers::getUnknownBlockStateData();
				}
			}
			unset(self::$missing[$key]);
		}

		if (self::$missing === []) {
			BlockInputData::from(self::$done, self::$toRuntime);
			self::$done = [];
			self::$isRunning = false;
		}
	}
}