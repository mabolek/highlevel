<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Counts the characters of a text or the items of a list.
 */
#[YamlValue('Length')]
final readonly class Length implements ValueTransformer
{
    public function __invoke(string|array $value): int
    {
        return is_array($value) ? count($value) : mb_strlen($value);
    }
}
