<?php

declare(strict_types=1);

namespace EasyEditProbe;

use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\ExpandingStaticBlockListSelection;
use platz1de\EasyEdit\selection\VerticalStaticBlockListSelection;
use platz1de\EasyEdit\selection\identifier\SelectionSerializer;
use platz1de\EasyEdit\selection\identifier\StoredSelectionIdentifier;
use platz1de\EasyEdit\thread\input\InputData;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\world\blockupdate\InjectingData;
use platz1de\EasyEdit\world\blockupdate\UpdateSubChunkBlocksInjector;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\block\VanillaBlocks;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\UpdateSubChunkBlocksPacketEntry;
use pocketmine\network\mcpe\protocol\UpdateSubChunkBlocksPacket;
use pocketmine\plugin\PluginBase;
use RuntimeException;

final class Probe extends PluginBase
{
	protected function onEnable(): void
	{
		$stateId = VanillaBlocks::STONE()->getStateId();
		$networkId = TypeConverter::getInstance()->getBlockTranslator()->internalIdToNetworkId($stateId);
		$base = new BlockPosition(-16, -16, 32);
		$reference = UpdateSubChunkBlocksPacket::create($base, [
			UpdateSubChunkBlocksPacketEntry::simple(new BlockPosition(3, -12, 7), $networkId)
		], []);
		$writer = new ByteBufferWriter();
		$reference->encode($writer);
		$encoded = $writer->getData();
		$reader = new ByteBufferReader($encoded);
		VarInt::readUnsignedInt($reader);
		$payload = substr($encoded, $reader->getOffset());

		$data = new InjectingData(-16, -16, 32);
		$data->writeBlock(3, -12, 7, $stateId);
		if ($data->toProtocol() !== $payload) {
			throw new RuntimeException("Block update payload differs from Axolotl-PM");
		}
		$injector = UpdateSubChunkBlocksInjector::create($payload);
		$writer = new ByteBufferWriter();
		$injector->encode($writer);
		if ($writer->getData() !== $encoded) {
			throw new RuntimeException("Injected packet differs from Axolotl-PM");
		}
		$decoded = new UpdateSubChunkBlocksInjector();
		$decoded->decode(new ByteBufferReader($encoded));
		$writer = new ByteBufferWriter();
		$decoded->encode($writer);
		if ($writer->getData() !== $encoded) {
			throw new RuntimeException("Injected packet failed to round-trip");
		}

		$id = new StoredSelectionIdentifier(42);
		$restored = SelectionSerializer::fastDeserialize(SelectionSerializer::fastSerialize($id));
		if (!$restored instanceof StoredSelectionIdentifier || $restored->getMagicId() !== 42) {
			throw new RuntimeException("Stored selection identifier failed to round-trip");
		}
		$cube = new Cube("test", new BlockVector(1, 2, 3), new BlockVector(4, 5, 6));
		$restored = SelectionSerializer::fastDeserialize(SelectionSerializer::fastSerialize($cube));
		if (!$restored instanceof Cube || $restored->getPos1() != $cube->getPos1() || $restored->getPos2() != $cube->getPos2()) {
			throw new RuntimeException("Cube selection failed to round-trip");
		}
		$pos = new BlockVector(1, 2, 3);
		foreach ([new ExpandingStaticBlockListSelection("test", $pos), new VerticalStaticBlockListSelection("test", $pos, $pos)] as $selection) {
			$restored = SelectionSerializer::fastDeserialize(SelectionSerializer::fastSerialize($selection));
			if (get_class($restored) !== get_class($selection) || $restored->getPos1() != $selection->getPos1()) {
				throw new RuntimeException("Specialized selection failed to round-trip");
			}
		}
		$stream = new ExtendedBinaryStream();
		$stream->putString(CleanStorageTask::class);
		$stream->putInt(0);
		$message = InputData::fastDeserialize($stream->getBuffer());
		if (!$message instanceof CleanStorageTask || $message->fastSerialize() !== $stream->getBuffer()) {
			throw new RuntimeException("Worker message failed to round-trip");
		}
		$this->getServer()->getPluginManager()->registerEvents(new OutgoingPacketProbe($this), $this);
		$this->getLogger()->info("EasyEdit compatibility probe passed");
	}
}
