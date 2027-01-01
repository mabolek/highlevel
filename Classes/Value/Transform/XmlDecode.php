<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Data\Xml;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns XML into an array. See Xml for the names in it.
 */
#[YamlValue('XmlDecode')]
final readonly class XmlDecode implements ValueTransformer
{
    /**
     * @param list<string> $lists Names of elements that can occur several times
     */
    public function __construct(
        private array $lists = [],
    ) {
    }

    public function __invoke(string $value): array
    {
        return Xml::decode($value, $this->lists);
    }
}
