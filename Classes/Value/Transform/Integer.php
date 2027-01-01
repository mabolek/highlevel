<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns a text into a whole number. Everything after the number is removed.
 */
#[YamlValue('Integer')]
final readonly class Integer implements ValueTransformer
{
    public function __invoke(string $value): int
    {
        return (int)$value;
    }
}
