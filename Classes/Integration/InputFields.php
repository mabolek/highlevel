<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

use Mabolek\Highlevel\Integration\Field\FieldException;
use Mabolek\Highlevel\Localization\Label;
use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * The fields of dashboard widgets and buttons. They look like the ones of content elements, but have fewer options.
 */
final class InputFields
{
    public const WIDGET_TYPES = ['check', 'input', 'number', 'select'];
    public const BUTTON_TYPES = ['check', 'input', 'number', 'select', 'text'];
    public const WIDGET_KEYS = ['default', 'description', 'items', 'label', 'type'];
    public const BUTTON_KEYS = ['default', 'description', 'items', 'label', 'required', 'type'];

    /**
     * @param array<string, mixed> $fields
     * @param list<string> $types
     * @param list<string> $keys Allowed options
     * @throws \InvalidArgumentException
     */
    public static function validate(array $fields, array $types, array $keys): void
    {
        foreach ($fields as $name => $field) {
            self::validateField($name, $field, $types, $keys);
        }
    }

    /**
     * What the field has before somebody changes it
     *
     * @param array $field Valid configuration
     */
    public static function getDefault(array $field, LanguageService $languageService): string|int|bool
    {
        $default = $field['default'] ?? null;

        if (Label::isLabel($default)) {
            return $languageService->sL($default);
        }

        return $default ?? match ($field['type']) {
            'check' => false,
            'number' => 0,
            'select' => (string)array_key_first(self::getOptions($field)),
            default => '',
        };
    }

    /**
     * @return array<int|string, string> Value => label
     */
    public static function getOptions(array $field): array
    {
        return array_column($field['items'] ?? [], 'label', 'value');
    }

    /**
     * @param array<string, array> $fields Valid configuration
     * @param array<string, mixed> $input From the browser
     * @return array<string, string|int|bool> One value for each field, with the type that belongs to it
     * @throws FieldException If a required field is empty
     */
    public static function read(array $fields, array $input): array
    {
        $values = [];

        foreach ($fields as $name => $field) {
            $value = $input[$name] ?? null;
            $isUsable = is_scalar($value)
                && ($field['type'] !== 'select' || isset(self::getOptions($field)[(string)$value]));

            $values[$name] = $isUsable
                ? match ($field['type']) {
                    'check' => (bool)$value,
                    'number' => (int)$value,
                    default => trim((string)$value),
                }
            : self::getDefault($field, $GLOBALS['LANG']);

            // Browsers check this too, but services can cost money for each request.
            if (($field['required'] ?? false) && in_array($values[$name], ['', false], true)) {
                throw new FieldException(
                    '"%s" is required.',
                    1767267956,
                    [$GLOBALS['LANG']->sL($field['label'])]
                );
            }
        }

        return $values;
    }

    /**
     * @param array<string, array> $fields Valid configuration
     * @return list<array<string, mixed>> For the JavaScript
     */
    public static function describe(array $fields): array
    {
        $languageService = $GLOBALS['LANG'];

        return array_map(
            static fn(string $name, array $field): array => [
                'name' => $name,
                'type' => $field['type'],
                'label' => $languageService->sL($field['label']),
                'description' => $languageService->sL($field['description'] ?? ''),
                'default' => self::getDefault($field, $languageService),
                'isRequired' => $field['required'] ?? false,
                'options' => array_map(
                    static fn(string $label, int|string $value): array => [
                        'value' => (string)$value,
                        'label' => $languageService->sL($label),
                    ],
                    self::getOptions($field),
                    array_keys(self::getOptions($field))
                ),
            ],
            array_keys($fields),
            $fields
        );
    }

    /**
     * @param list<string> $types
     * @param list<string> $keys
     * @throws \InvalidArgumentException
     */
    private static function validateField(string $name, mixed $field, array $types, array $keys): void
    {
        if (!is_array($field) || !isset($field['label'], $field['type'])) {
            throw new \InvalidArgumentException('Field "' . $name . '" needs a "label" and a "type".', 1767267902);
        }

        if (!in_array($field['type'], $types, true)) {
            throw new \InvalidArgumentException(
                'The "type" of field "' . $name . '" must be one of: ' . implode(', ', $types) . '.',
                1767267903
            );
        }

        $unknown = array_diff(array_keys($field), $keys);

        if ($unknown !== []) {
            throw new \InvalidArgumentException(
                'Field "' . $name . '" cannot have "' . implode('", "', $unknown) . '" here. Available: '
                . implode(', ', $keys) . '.',
                1767267904
            );
        }

        if ($field['type'] === 'select' && self::getOptions($field) === []) {
            throw new \InvalidArgumentException(
                'Field "' . $name . '" needs "items" with a "label" and a "value".',
                1767267905
            );
        }
    }
}
