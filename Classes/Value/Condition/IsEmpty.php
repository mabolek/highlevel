<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether a text has only spaces, or a list has no items. The number 0 is not empty.
 */
#[YamlValue('IsEmpty')]
final readonly class IsEmpty implements ValueTransformer
{
    public function __invoke(mixed $value): bool
    {
        return match (true) {
            is_array($value) => $value === [],
            is_object($value) => false,
            default => trim((string)$value) === '',
        };
    }
}
