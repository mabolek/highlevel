<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Removes spaces and line breaks at the beginning and the end.
 */
#[YamlValue('Trim')]
final readonly class Trim extends TextTransform
{
    protected function transform(string $value, Context $context): string
    {
        return trim($value);
    }
}
