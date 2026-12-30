<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns a text into a whole number. Everything after the number is removed.
 */
#[YamlValue('Integer')]
final readonly class Integer extends TextTransform
{
    protected function transform(string $value, Context $context): int
    {
        return (int)$value;
    }
}
