<?php

namespace platz1de\EasyEdit\task\editing;

use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\math\BlockVector;
use platz1de\EasyEdit\result\EditTaskResult;
use platz1de\EasyEdit\selection\identifier\StoredSelectionIdentifier;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\task\EditThreadExclusive;
use platz1de\EasyEdit\task\ExecutableTask;
use platz1de\EasyEdit\thread\EditThread;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;

/** Smooth one layer of a matching top or bottom surface using an unchanged 3x3 neighborhood. */
/** @extends ExecutableTask<EditTaskResult> */
final class FaceSmoothTask extends ExecutableTask
{
    use EditThreadExclusive;

    private StaticBlockListSelection $undo;
    private EditTaskHandler $handler;

    public function __construct(private string $world, private BlockVector $point, private bool $down, private int $radius)
    {
        parent::__construct();
    }

    public function getTaskName(): string
    {
        return 'face-smooth';
    }

    protected function executeInternal(): EditTaskResult
    {
        if ($this->radius < 1 || $this->radius > 16) {
            throw new \InvalidArgumentException('Face smoothing radius must be between 1 and 16');
        }
        $r = $this->radius;
        $p = $this->point;
        $min = new BlockVector($p->x - $r, max(World::Y_MIN, $p->y - $r), $p->z - $r);
        $max = new BlockVector($p->x + $r, min(World::Y_MAX - 1, $p->y + $r), $p->z + $r);
        $this->undo = new StaticBlockListSelection($this->world, $min, $max, false);
        $this->handler = new EditTaskHandler($this->world, $this->undo);
        $chunks = new FullChunkHandler($this->world);
        EasyEdit::getEnv()->initChunkHandler($chunks);
        for ($x = ($min->x - 1) >> 4; $x <= ($max->x + 1) >> 4; ++$x) {
            for ($z = ($min->z - 1) >> 4; $z <= ($max->z + 1) >> 4; ++$z) {
                $chunks->request(World::chunkHash($x, $z));
            }
        }
        while (!$chunks->isDone()) {
            EditThread::getInstance()->checkExecution();
            EditThread::getInstance()->waitForData();
        }
        foreach ($chunks->getChunks() as $hash => $chunk) {
            $this->handler->setChunk($hash, $chunk);
        }
        $air = VanillaBlocks::AIR()->getStateId();
        $material = $this->handler->getBlock($p->x, $p->y, $p->z);
        if ($material === $air || $this->handler->getTile($p->x, $p->y, $p->z) !== null) {
            return new EditTaskResult(0, $this->undo);
        }
        $direction = $this->down ? -1 : 1;
        $heights = [];
        for ($x = $min->x - 1; $x <= $max->x + 1; ++$x) {
            EditThread::getInstance()->checkExecution();
            for ($z = $min->z - 1; $z <= $max->z + 1; ++$z) {
                for ($y = $this->down ? $min->y : $max->y;
                     $y >= $min->y && $y <= $max->y; $y -= $direction) {
                    $block = $this->handler->getBlock($x, $y, $z);
                    if ($block === $air) {
                        continue;
                    }
                    $outside = $y + $direction;
                    if ($block === $material && $outside >= World::Y_MIN && $outside < World::Y_MAX
                        && $this->handler->getBlock($x, $outside, $z) === $air && $this->handler->getTile($x, $y, $z) === null) {
                        $heights[$x][$z] = $y;
                    }
                    break;
                }
            }
        }
        for ($x = $min->x; $x <= $max->x; ++$x) {
            EditThread::getInstance()->checkExecution();
            for ($z = $min->z; $z <= $max->z; ++$z) {
                if (($x - $p->x) ** 2 + ($z - $p->z) ** 2 > $r ** 2 || !isset($heights[$x][$z])) {
                    continue;
                }
                $neighbors = [];
                for ($dx = -1; $dx <= 1; ++$dx) {
                    for ($dz = -1; $dz <= 1; ++$dz) {
                        if (isset($heights[$x + $dx][$z + $dz])) {
                            $neighbors[] = $heights[$x + $dx][$z + $dz];
                        }
                    }
                }
                if (count($neighbors) !== 9) {
                    continue;
                }
                sort($neighbors, SORT_NUMERIC);
                $height = $heights[$x][$z];
                $difference = ($neighbors[4] - $height) * $direction;
                if ($difference > 0) {
                    $to = $height + $direction;
                    if ($to >= $min->y && $to <= $max->y && $this->handler->getBlock($x, $to, $z) === $air && $this->handler->getTile($x, $to, $z) === null) {
                        $this->handler->changeBlock($x, $to, $z, $material);
                    }
                } elseif ($difference < 0) {
                    $inside = $height - $direction;
                    if ($inside >= World::Y_MIN && $inside < World::Y_MAX && $this->handler->getBlock($x, $inside, $z) === $material
                        && $this->handler->getTile($x, $inside, $z) === null) {
                        $this->handler->changeBlock($x, $height, $z, $air);
                    }
                }
            }
        }
        $this->handler->finish();
        return new EditTaskResult($this->handler->getChangedBlockCount(), $this->undo);
    }

    public function attemptRecovery(): EditTaskResult
    {
        return new EditTaskResult(0, StoredSelectionIdentifier::invalid());
    }

    public function putData(ExtendedBinaryStream $stream): void
    {
        $stream->putString($this->world);
        $stream->putBlockVector($this->point);
        $stream->putBool($this->down);
        $stream->putInt($this->radius);
    }

    public function parseData(ExtendedBinaryStream $stream): void
    {
        $this->world = $stream->getString();
        $this->point = $stream->getBlockVector();
        $this->down = $stream->getBool();
        $this->radius = $stream->getInt();
    }
}
