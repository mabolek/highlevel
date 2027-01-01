<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

final class ValueResolver
{
    /**
     * Returns the value of a ValueProvider. In an array, all of them are replaced. Everything else stays as it is.
     */
    public static function resolve(mixed $value, Context $context): mixed
    {
        return match (true) {
            $value instanceof ValueProvider => $value->resolve($context),
            is_array($value) => self::resolveAll($value, $context),
            default => $value,
        };
    }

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
        return ValueType::convert(self::resolve($value, $context), ['string']);
    }
}
