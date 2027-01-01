<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Encodes a text for use in an address. Requests already do this for "query" and "urlVariables".
 */
#[YamlValue('UrlEncode')]
final readonly class UrlEncode implements ValueTransformer
{
    public function __invoke(string $value): string
    {
        return rawurlencode($value);
    }
}
