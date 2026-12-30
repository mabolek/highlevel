<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Counts the characters of a text or the items of a list.
 */
#[YamlValue('Length')]
final readonly class Length implements ValueProvider
{
    public function __construct(
        private string|array|ValueProvider $value,
    ) {
    }

    public function resolve(Context $context): string
    {
        $value = $this->value instanceof ValueProvider ? $this->value->resolve($context) : $this->value;

        return (string)(is_array($value) ? count($value) : mb_strlen((string)$value));
    }
}
