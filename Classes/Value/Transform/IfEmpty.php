<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Uses something else if a text has only spaces, or if a list has no items. The number 0 is not empty.
 */
#[YamlValue('IfEmpty')]
final readonly class IfEmpty implements ValueTransformer
{
    /**
     * @param mixed $then Is only loaded if it is needed
     */
    public function __construct(
        private mixed $then,
    ) {
    }

    public function __invoke(mixed $value, Context $context): mixed
    {
        $isEmpty = match (true) {
            is_array($value) => $value === [],
            is_object($value) => false,
            default => trim((string)$value) === '',
        };

        return $isEmpty ? ValueResolver::resolve($this->then, $context) : $value;
    }
}
