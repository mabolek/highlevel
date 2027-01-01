<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether a text contains another one, or a list has an item with exactly this text.
 */
#[YamlValue('Contains')]
final readonly class Contains implements ValueTransformer
{
    public function __construct(
        private mixed $search,
    ) {
    }

    public function __invoke(string|array $value, Context $context): bool
    {
        $search = ValueResolver::text($this->search, $context);

        if (is_string($value)) {
            return str_contains($value, $search);
        }

        foreach ($value as $item) {
            if (is_scalar($item) && (string)$item === $search) {
                return true;
            }
        }

        return false;
    }
}
