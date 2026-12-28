<?php

declare(strict_types=1);

namespace EasyEditProbe;

use platz1de\EasyEdit\world\blockupdate\UpdateSubChunkBlocksInjector;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\handler\PacketHandler;
use pocketmine\network\mcpe\protocol\UpdateSubChunkBlocksPacket;
use RuntimeException;

final class OutgoingPacketProbe implements Listener
{
	private bool $reported = false;

	public function __construct(private Probe $plugin)
	{
	}

	public function onSend(DataPacketSendEvent $event): void
	{
		foreach ($event->getPackets() as $packet) {
			if (!$packet instanceof UpdateSubChunkBlocksInjector) {
				continue;
			}
			$handler = new class extends PacketHandler {
				public ?UpdateSubChunkBlocksPacket $received = null;

				public function handleUpdateSubChunkBlocks(UpdateSubChunkBlocksPacket $packet): bool
				{
					$this->received = $packet;
					return true;
				}
			};
			if (!$packet->handle($handler) || $handler->received === null) {
				throw new RuntimeException("Outgoing block update was not passed to the packet handler");
			}
			$original = new ByteBufferWriter();
			$decoded = new ByteBufferWriter();
			$packet->encode($original);
			$handler->received->encode($decoded);
			if ($original->getData() !== $decoded->getData()) {
				throw new RuntimeException("Outgoing block update changed when handled");
			}
			if (!$this->reported) {
				$this->reported = true;
				$this->plugin->getLogger()->info("EasyEdit outgoing packet handler probe passed");
			}
		}
	}
}
