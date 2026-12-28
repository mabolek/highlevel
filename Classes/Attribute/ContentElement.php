<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Attribute;

use Mabolek\Highlevel\Value\Input;

/**
 * Turns an invokable class that returns an array into a content element, rendered with a Fluid template from
 * Resources/Private/ContentElements/ in the same extension.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class ContentElement
{
    /**
     * @param string $name Used for the content type and, with the first letter in uppercase, the template name
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param array<string, array> $fields Input from the editor. Name => "label", "description", and TCA configuration
     * @param bool $list Whether the data is a list of items. Always true with $detail and $pagination.
     * @param string $template Template name. Default: $name with the first letter in uppercase
     * @param int $cacheLifetime How long pages with this element are cached, in seconds
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $description = '',
        public string $icon = 'content-plugin',
        public string $group = 'default',
        public array $fields = [],
        public bool $list = false,
        public ?Detail $detail = null,
        public ?Pagination $pagination = null,
        public string $template = '',
        public int $cacheLifetime = 3600,
    ) {
        if (preg_match('/^[a-z][A-Za-z0-9]*$/', $name) !== 1) {
            throw new \InvalidArgumentException(
                'Content element name "' . $name . '" must be in lowerCamelCase.',
                1767267832
            );
        }

        foreach ($fields as $field => $configuration) {
            $isComplete = is_array($configuration) && isset($configuration['label'], $configuration['type']);

            if ($field === 'detailPage' || !$isComplete) {
                throw new \InvalidArgumentException(
                    'Field "' . $field . '" needs a "label" and a "type", and cannot be called "detailPage".',
                    1767267833
                );
            }
        }

        if ($pagination?->itemsPerPage instanceof Input && !isset($fields[$pagination->itemsPerPage->name])) {
            throw new \InvalidArgumentException(
                'There is no field "' . $pagination->itemsPerPage->name . '" for "itemsPerPage".',
                1767267862
            );
        }

        if ($pagination !== null && $pagination->total !== '' && $detail !== null && $detail->data === '') {
            throw new \InvalidArgumentException(
                'With "total", the list never contains all items, so "detail" needs its own "data".',
                1767267863
            );
        }
    }

    public function toArray(): array
    {
        $template = $this->template !== '' ? $this->template : ucfirst($this->name);

        return [
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'icon' => $this->icon,
            'group' => $this->group,
            'fields' => $this->fields,
            'list' => $this->list || $this->detail !== null || $this->pagination !== null,
            'template' => $template,
            'cacheLifetime' => $this->cacheLifetime,
            'pagination' => $this->pagination === null ? [] : [
                'itemsPerPage' => is_int($this->pagination->itemsPerPage) ? $this->pagination->itemsPerPage : 0,
                'itemsPerPageField' => $this->pagination->itemsPerPage instanceof Input
                    ? $this->pagination->itemsPerPage->name
                    : '',
                'items' => $this->pagination->items,
                'total' => $this->pagination->total,
            ],
            'detail' => $this->detail === null ? [] : [
                'identifier' => $this->detail->identifier,
                'title' => $this->detail->title,
                'data' => $this->detail->data,
                'template' => $this->detail->template !== '' ? $this->detail->template : $template . 'Detail',
            ],
        ];
    }
}
