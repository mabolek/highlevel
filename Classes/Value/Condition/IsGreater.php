<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether a number is higher than another one.
 */
#[YamlValue('IsGreater')]
final readonly class IsGreater implements ValueTransformer
{
    public function __construct(
        private mixed $than,
    ) {
    }

    /**
     * @throws \RuntimeException If one of them is not a number
     */
    public function __invoke(string $value, Context $context): bool
    {
        return ValueResolver::number($value, $context) > ValueResolver::number($this->than, $context);
    }
}
