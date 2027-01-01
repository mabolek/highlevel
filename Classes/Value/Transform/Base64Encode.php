<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Encodes a text or the content of a file.
 */
#[YamlValue('Base64Encode')]
final readonly class Base64Encode implements ValueTransformer
{
    public function __invoke(string $value): string
    {
        return base64_encode($value);
    }
}
