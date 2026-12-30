<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Encodes a text for use in an address. RestRequest already does this for "query" and "urlVariables".
 */
#[YamlValue('UrlEncode')]
final readonly class UrlEncode extends TextTransform
{
    protected function transform(string $value, Context $context): string
    {
        return rawurlencode($value);
    }
}
