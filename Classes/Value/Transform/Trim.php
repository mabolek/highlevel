<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Removes spaces and line breaks at the beginning and the end.
 */
#[YamlValue('Trim')]
final readonly class Trim implements ValueTransformer
{
    public function __invoke(string $value): string
    {
        return trim($value);
    }
}
