<?php

namespace platz1de\EasyEdit\selection\identifier;

use InvalidArgumentException;
use platz1de\EasyEdit\selection\BinaryBlockListStream;
use platz1de\EasyEdit\selection\Cone;
use platz1de\EasyEdit\selection\Cube;
use platz1de\EasyEdit\selection\Cylinder;
use platz1de\EasyEdit\selection\DynamicBlockListSelection;
use platz1de\EasyEdit\selection\Ellipsoid;
use platz1de\EasyEdit\selection\ExpandingStaticBlockListSelection;
use platz1de\EasyEdit\selection\LinearSelection;
use platz1de\EasyEdit\selection\NonSavingBlockListSelection;
use platz1de\EasyEdit\selection\Pyramid;
use platz1de\EasyEdit\selection\PolygonSelection;
use platz1de\EasyEdit\selection\Sphere;
use platz1de\EasyEdit\selection\StaticBlockListSelection;
use platz1de\EasyEdit\selection\Torus;
use platz1de\EasyEdit\selection\VerticalStaticBlockListSelection;
use UnexpectedValueException;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;

class SelectionSerializer
{
	public static function fastSerialize(SelectionIdentifier $identifier): string
	{
		$stream = new ExtendedBinaryStream();
		$stream->putString(get_class($identifier));
		$stream->putString($identifier->fastSerialize());
		return $stream->getBuffer();
	}

	public static function fastDeserialize(string $data): SelectionIdentifier
	{
		$stream = new ExtendedBinaryStream($data);
		/**
		 * @noinspection PhpRedundantVariableDocTypeInspection PhpStorm... this is not redundant, you'll complain about it either way
		 * @var class-string<SelectionIdentifier> $class
		 */
		$class = $stream->getString();
		$payload = $stream->getString();
		return match ($class) {
			BinaryBlockListStream::class => BinaryBlockListStream::fastDeserialize($payload),
			Cone::class => Cone::fastDeserialize($payload),
			Cube::class => Cube::fastDeserialize($payload),
			Cylinder::class => Cylinder::fastDeserialize($payload),
			DynamicBlockListSelection::class => DynamicBlockListSelection::fastDeserialize($payload),
			Ellipsoid::class => Ellipsoid::fastDeserialize($payload),
			ExpandingStaticBlockListSelection::class => ExpandingStaticBlockListSelection::fastDeserialize($payload),
			LinearSelection::class => LinearSelection::fastDeserialize($payload),
			NonSavingBlockListSelection::class => NonSavingBlockListSelection::fastDeserialize($payload),
			Pyramid::class => Pyramid::fastDeserialize($payload),
			PolygonSelection::class => PolygonSelection::fastDeserialize($payload),
			Sphere::class => Sphere::fastDeserialize($payload),
			StaticBlockListSelection::class => StaticBlockListSelection::fastDeserialize($payload),
			Torus::class => Torus::fastDeserialize($payload),
			VerticalStaticBlockListSelection::class => VerticalStaticBlockListSelection::fastDeserialize($payload),
			StoredSelectionIdentifier::class => StoredSelectionIdentifier::fastDeserialize($payload),
			default => throw new UnexpectedValueException("Unknown selection identifier $class")
		};
	}

	/**
	 * @param string $data
	 * @return BlockListSelectionIdentifier
	 */
	public static function mustGetBlockList(string $data): BlockListSelectionIdentifier
	{
		$identifier = self::fastDeserialize($data);
		if ($identifier instanceof BlockListSelectionIdentifier) {
			return $identifier;
		}
		throw new InvalidArgumentException("Expected BlockListSelectionIdentifier, got " . get_class($identifier));
	}
}
