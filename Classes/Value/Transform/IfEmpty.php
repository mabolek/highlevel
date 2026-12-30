<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Uses something else if a text has only spaces, or if a list has no items. The number 0 is not empty.
 */
#[YamlValue('IfEmpty')]
final readonly class IfEmpty implements ValueProvider
{
    /**
     * @param mixed $then Is only loaded if it is needed
     */
    public function __construct(
        private string|ValueProvider $value,
        private mixed $then,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        [$value] = ValueResolver::resolveAll([$this->value], $context);
        $isEmpty = is_array($value) ? $value === [] : trim((string)$value) === '';

        return $isEmpty ? ValueResolver::resolveAll([$this->then], $context)[0] : $value;
    }
}
