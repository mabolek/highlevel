<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use TYPO3\CMS\Core\Resource\File;

/**
 * Makes any value usable for a field or button. This is what "value: !SomeObject" in YAML becomes.
 */
final readonly class InvokableFieldValue
{
    public function __construct(
        private ValueProvider $value,
    ) {
    }

    public function __invoke(Context $context): string|File
    {
        $value = $this->value->resolve($context);

        return $value instanceof File ? $value : ValueResolver::text($value, $context);
    }
}
