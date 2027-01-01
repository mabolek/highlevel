<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether a text is exactly the same as one in a list.
 */
#[YamlValue('IsOneOf')]
final readonly class IsOneOf implements ValueTransformer
{
    /**
     * @param list<mixed> $values
     */
    public function __construct(
        private array $values,
    ) {
    }

    public function __invoke(string $value, Context $context): bool
    {
        foreach ($this->values as $item) {
            if ($value === ValueResolver::text($item, $context)) {
                return true;
            }
        }

        return false;
    }
}
