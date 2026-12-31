<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;
use TYPO3\CMS\Core\Resource\File;

final class ValueResolver
{
    /**
     * Replaces every ValueProvider in a nested array with its value.
     */
    public static function resolveAll(array $values, Context $context): array
    {
        array_walk_recursive($values, static function (mixed &$value) use ($context): void {
            if ($value instanceof ValueProvider) {
                $value = $value->resolve($context);
            }
        });

        return $values;
    }

    /**
     * @throws \RuntimeException If the value is a list, an object, or a file and cannot be used as text
     */
    public static function text(mixed $value, Context $context): string
    {
        if ($value instanceof ValueProvider) {
            $value = $value->resolve($context);
        }

        if (is_array($value)) {
            throw new \RuntimeException('Expected text, but got a list or an object.', 1767267830);
        }

        if ($value instanceof File) {
            throw new \RuntimeException('Expected text, but got a file.', 1767267913);
        }

        return (string)$value;
    }
}
