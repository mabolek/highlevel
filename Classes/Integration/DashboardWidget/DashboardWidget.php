<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\DashboardWidget;

use Mabolek\Highlevel\Integration\InputFields;
use Mabolek\Highlevel\Integration\IntegrationAttribute;

/**
 * Turns an invokable class into a widget for the dashboard.
 *
 * The class can ask for a DashboardWidgetContext and returns a text, a number, or an array.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class DashboardWidget implements IntegrationAttribute
{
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

        InputFields::validate($fields, InputFields::WIDGET_TYPES, InputFields::WIDGET_KEYS);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
