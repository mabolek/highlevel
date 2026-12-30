<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Encodes a text or the content of a file.
 */
#[YamlValue('Base64Encode')]
final readonly class Base64Encode extends TextTransform
{
    protected function transform(string $value, Context $context): string
    {
        return base64_encode($value);
    }
}
