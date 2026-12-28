<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Value\Source\Input;

/**
 * Turns an invokable class that returns a list of arrays into a content element that shows several items, rendered with
 * a Fluid template from Resources/Private/ContentElements/ in the same extension.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class ListContentElement extends ContentElement
{
    /**
     * @param string $name Used for the content type and, with the first letter in uppercase, the template name
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param array<string, array> $fields Input from the editor. Name => "label", "description", and TCA configuration
     * @param SingleView|null $singleView Gives each item its own page
     * @param Pagination|null $pagination Splits the list into pages
     * @param string $template Template name. Default: $name with the first letter in uppercase
     * @param int $cacheLifetime How long pages with this element are cached, in seconds
     * @throws \InvalidArgumentException
     */
    public function __construct(
        string $name,
        string $label,
        string $description = '',
        string $icon = 'content-plugin',
        string $group = 'default',
        array $fields = [],
        public ?SingleView $singleView = null,
        public ?Pagination $pagination = null,
        string $template = '',
        int $cacheLifetime = 3600,
    ) {
        parent::__construct($name, $label, $description, $icon, $group, $fields, $template, $cacheLifetime);

        $itemsPerPage = $pagination?->itemsPerPage;

        if ($itemsPerPage instanceof Input && !isset($fields[$itemsPerPage->getName()])) {
            throw new \InvalidArgumentException(
                'There is no field "' . $itemsPerPage->getName() . '" for "itemsPerPage".',
                1767267862
            );
        }

        if ($pagination !== null && $pagination->total !== '' && $singleView !== null && $singleView->value === '') {
            throw new \InvalidArgumentException(
                'With "total", the list never contains all items, so "singleView" needs its own "value".',
                1767267863
            );
        }
    }

    public function toArray(): array
    {
        $itemsPerPage = $this->pagination?->itemsPerPage;

        return [
            ...parent::toArray(),
            'isList' => true,
            'pagination' => $this->pagination === null ? [] : [
                'itemsPerPage' => is_int($itemsPerPage) ? $itemsPerPage : 0,
                'itemsPerPageField' => $itemsPerPage instanceof Input ? $itemsPerPage->getName() : '',
                'items' => $this->pagination->items,
                'total' => $this->pagination->total,
            ],
            'singleView' => $this->singleView === null ? [] : [
                'identifier' => $this->singleView->identifier,
                'title' => $this->singleView->title,
                'value' => $this->singleView->value,
                'template' => $this->singleView->template !== ''
                    ? $this->singleView->template
                    : $this->getTemplate() . 'SingleView',
            ],
        ];
    }
}
