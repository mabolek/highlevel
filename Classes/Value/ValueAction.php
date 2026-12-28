<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\FieldContext;

/**
 * Makes any value usable as the action of a button. This is what "action: !SomeObject" in YAML becomes.
 */
final readonly class ValueAction
{
    public function __construct(
        private ValueProvider $value,
    ) {
    }

    public function __invoke(FieldContext $context): string
    {
        return ValueResolver::text($this->value, $context);
    }
}
