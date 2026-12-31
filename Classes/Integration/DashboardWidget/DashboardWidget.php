<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\DashboardWidget;

use Mabolek\Highlevel\Integration\IntegrationAttribute;

/**
 * Turns an invokable class into a widget for the dashboard.
 *
 * The class can ask for a DashboardWidgetContext and returns a text, a number, or an array.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class DashboardWidget implements IntegrationAttribute
{
    public const FIELD_TYPES = ['check', 'input', 'number', 'select'];
    private const FIELD_KEYS = ['default', 'description', 'items', 'label', 'type'];
    private const SIZES = ['small', 'medium', 'large'];

    /**
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param string $group Identifier of the tab in the window for adding widgets
     * @param string $height "small", "medium", or "large"
     * @param string $width "small", "medium", or "large"
     * @param array<string, array> $fields Settings of the widget. Name => "label", "type", "description", "default",
     *     and "items" for "select"
     * @param string $itemTitle If the value is a list of arrays: the key with the title of an item
     * @param string $itemLink If the value is a list of arrays: the key with the address of an item
     * @param string $template Name of a Fluid template in Resources/Private/DashboardWidgets/
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $label,
        public string $description = '',
        public string $icon = 'content-dashboard',
        public string $group = 'general',
        public string $height = 'small',
        public string $width = 'small',
        public array $fields = [],
        public string $itemTitle = '',
        public string $itemLink = '',
        public string $template = '',
    ) {
        if (!in_array($height, self::SIZES, true) || !in_array($width, self::SIZES, true)) {
            throw new \InvalidArgumentException(
                '"height" and "width" must be one of: ' . implode(', ', self::SIZES) . '.',
                1767267900
            );
        }

        if (($itemLink !== '' && $itemTitle === '') || ($itemTitle !== '' && $template !== '')) {
            throw new \InvalidArgumentException(
                '"itemLink" needs "itemTitle", and neither of them can be combined with "template".',
                1767267901
            );
        }

        foreach ($fields as $name => $field) {
            $this->validateField($name, $field);
        }
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function validateField(string $name, mixed $field): void
    {
        if (!is_array($field) || !isset($field['label'], $field['type'])) {
            throw new \InvalidArgumentException('Field "' . $name . '" needs a "label" and a "type".', 1767267902);
        }

        if (!in_array($field['type'], self::FIELD_TYPES, true)) {
            throw new \InvalidArgumentException(
                'The "type" of field "' . $name . '" must be one of: ' . implode(', ', self::FIELD_TYPES) . '.',
                1767267903
            );
        }

        $unknown = array_diff(array_keys($field), self::FIELD_KEYS);

        if ($unknown !== []) {
            throw new \InvalidArgumentException(
                'Field "' . $name . '" cannot have "' . implode('", "', $unknown)
                . '" in a dashboard widget. Available: ' . implode(', ', self::FIELD_KEYS) . '.',
                1767267904
            );
        }

        if ($field['type'] === 'select' && array_column($field['items'] ?? [], 'label', 'value') === []) {
            throw new \InvalidArgumentException(
                'Field "' . $name . '" needs "items" with a "label" and a "value".',
                1767267905
            );
        }
    }
}
