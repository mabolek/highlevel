<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;

/**
 * Makes any value usable for a button. This is what "value: !SomeObject" in YAML becomes.
 */
final readonly class FieldButtonValue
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
