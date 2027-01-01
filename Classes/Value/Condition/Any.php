<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether at least one condition is true. Stops at the first one that is.
 *
 * In YAML, the conditions are a list directly below the tag.
 */
#[YamlValue('Any')]
final readonly class Any implements ValueProvider
{
    /**
     * @param list<mixed> $conditions
     */
    public function __construct(
        private array $conditions,
    ) {
    }

    public function resolve(Context $context): bool
    {
        foreach ($this->conditions as $condition) {
            if (ValueResolver::isTrue($condition, $context)) {
                return true;
            }
        }

        return false;
    }
}
