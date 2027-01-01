<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns a condition around.
 */
#[YamlValue('Not')]
final readonly class Not implements ValueTransformer
{
    public function __invoke(mixed $value): bool
    {
        return !(bool)$value;
    }
}
