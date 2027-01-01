<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Data\Xml;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns everything below it in YAML, or the result of the previous step, into XML. See Xml for the names.
 */
#[YamlValue('XmlEncode', usesAllKeys: true)]
final readonly class XmlEncode implements ValueTransformer
{
    public function __invoke(array $value): string
    {
        return Xml::encode($value);
    }
}
