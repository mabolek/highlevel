<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether two texts are exactly the same.
 */
#[YamlValue('IsEqual')]
final readonly class IsEqual implements ValueTransformer
{
    public function __construct(
        private mixed $to,
    ) {
    }

    public function __invoke(string $value, Context $context): bool
    {
        return $value === ValueResolver::text($this->to, $context);
    }
}
