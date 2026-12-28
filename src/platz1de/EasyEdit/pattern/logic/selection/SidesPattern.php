<?php

namespace platz1de\EasyEdit\pattern\logic\selection;

use platz1de\EasyEdit\pattern\parser\ParseError;
use platz1de\EasyEdit\pattern\Pattern;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\Pyramid;
use platz1de\EasyEdit\selection\Cylinder;
use platz1de\EasyEdit\selection\Selection;
use platz1de\EasyEdit\selection\SelectionContext;
use platz1de\EasyEdit\selection\Sphere;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;
use platz1de\EasyEdit\utils\ShapeDimensions;
use platz1de\EasyEdit\world\ChunkController;

class SidesPattern extends Pattern
{
	/**
	 * @param float     $thickness
	 * @param Pattern[] $pieces
	 */
	public function __construct(private float $thickness, array $pieces)
	{
		parent::__construct($pieces);
		$this->thickness = ShapeDimensions::normalizeThickness($thickness);
	}

	/**
	 * @param int             $x
	 * @param int             $y
	 * @param int             $z
	 * @param ChunkController $iterator
	 * @param Selection       $selection
	 * @return bool
	 */
	public function isValidAt(int $x, int $y, int $z, ChunkController $iterator, Selection $selection): bool
	{
		if ($selection instanceof Pyramid) {
			$point = $selection->getPoint();
			$height = $selection->getHeight();
			$level = $y - $point->y;
			$size = $selection->getBaseSize();
			$levelSize = $height <= 1 ? $size : $size - (int) (($level / ($height - 1)) * $size);
			return $level < $this->thickness || $height - $level <= $this->thickness
				|| $levelSize - max(abs($x - $point->x), abs($z - $point->z)) < $this->thickness;
		}
		if ($selection instanceof Cube) {
			$min = $selection->getPos1();
			$max = $selection->getPos2();

			return ($x - $min->x + 1) <= $this->thickness || ($max->x - $x + 1) <= $this->thickness || ($y - $min->y + 1) <= $this->thickness || ($max->y - $y + 1) <= $this->thickness || ($z - $min->z + 1) <= $this->thickness || ($max->z - $z + 1) <= $this->thickness;
		}
		if ($selection instanceof Cylinder) {
			return $this->thickness >= $selection->getRadius() || (($x - $selection->getPoint()->x) ** 2) + (($z - $selection->getPoint()->z) ** 2) > (($selection->getRadius() - $this->thickness) ** 2) || ($y - $selection->getPos1()->y + 1) <= $this->thickness || ($selection->getPos2()->y - $y + 1) <= $this->thickness;
		}
		if ($selection instanceof Sphere) {
			return $this->thickness >= $selection->getRadius() || (($x - $selection->getPoint()->x) ** 2) + (($y - $selection->getPoint()->y) ** 2) + (($z - $selection->getPoint()->z) ** 2) > (($selection->getRadius() - $this->thickness) ** 2) || ($y - $selection->getPos1()->y + 1) <= $this->thickness || ($selection->getPos2()->y - $y + 1) <= $this->thickness;
		}
		throw new ParseError("Sides pattern does not support selection of type " . get_class($selection));
	}

	/**
	 * @param SelectionContext $context
	 */
	public function applySelectionContext(SelectionContext $context): void
	{
		$context->includeWalls($this->thickness)->includeVerticals($this->thickness);
	}

	/**
	 * @param ExtendedBinaryStream $stream
	 * @return void
	 */
	public function putData(ExtendedBinaryStream $stream): void
	{
		$stream->putFloat($this->thickness);
	}

	/**
	 * @param ExtendedBinaryStream $stream
	 * @return void
	 */
	public function parseData(ExtendedBinaryStream $stream): void
	{
		$this->thickness = $stream->getFloat();
	}
}
