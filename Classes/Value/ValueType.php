<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Localization\Phrase;
use TYPO3\CMS\Core\Resource\File;

/**
 * The types of values that classes can work with: "string", "array", File, and "mixed" for all of them. Numbers and
 * booleans count as "string".
 */
final class ValueType
{
    private const NAMES = ['string' => 'text', 'array' => 'a list or an object', File::class => 'a file'];

    /**
     * @param bool $isResult Whether a class returns the value. Numbers are fine then, because they become text.
     * @return list<string> Also contains types that are not supported. Without a type, it is "mixed".
     */
    public static function fromReflection(?\ReflectionType $type, bool $isResult): array
    {
        $types = [];

        foreach ($type instanceof \ReflectionUnionType ? $type->getTypes() : [$type] as $item) {
            $name = ltrim((string)($item ?? 'mixed'), '?');
            $isNumber = in_array($name, ['int', 'float', 'bool', 'true', 'false'], true);
            $types[] = $isResult && $isNumber ? 'string' : $name;
        }

        return array_values(array_unique(array_diff($types, ['null'])));
    }

    /**
     * @param list<string> $types
     */
    public static function areSupported(array $types): bool
    {
        return $types !== [] && array_diff($types, ['mixed', ...array_keys(self::NAMES)]) === [];
    }

    /**
     * Whether a value of one of the types can be used for one of the others.
     *
     * @param list<string> $given
     * @param list<string> $accepted
     */
    public static function canMatch(array $given, array $accepted): bool
    {
        return in_array('mixed', [...$given, ...$accepted], true) || array_intersect($given, $accepted) !== [];
    }

    /**
     * Only turns numbers and the like into text. A file never becomes its content without being asked.
     *
     * @param list<string> $types What is accepted
     * @throws LocalizedException
     */
    public static function convert(mixed $value, array $types): mixed
    {
        $type = match (true) {
            is_array($value) => 'array',
            $value instanceof File => File::class,
            default => 'string',
        };

        if (in_array('mixed', $types, true)) {
            return $value;
        }

        if (!in_array($type, $types, true)) {
            throw new LocalizedException('Expected %s, but got %s.', 1767267830, [
                array_reduce(
                    $types,
                    static fn(?Phrase $all, string $type): Phrase => $all === null
                        ? self::createName($type)
                        : new Phrase('%s or %s', 'type.or', [$all, self::createName($type)])
                ),
                self::createName($type),
            ]);
        }

        return $type === 'string' ? (string)$value : $value;
    }

    private static function createName(string $type): Phrase
    {
        return match ($type) {
            'string' => new Phrase('text', 'type.text'),
            'array' => new Phrase('a list or an object', 'type.list'),
            default => new Phrase('a file', 'type.file'),
        };
    }

    /**
     * @param list<string> $types
     */
    public static function describe(array $types): string
    {
        return implode(' or ', array_map(static fn(string $type): string => self::NAMES[$type] ?? $type, $types));
    }
}
