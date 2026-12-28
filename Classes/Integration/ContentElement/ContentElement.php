<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

/**
 * What all kinds of content elements have in common.
 */
abstract readonly class ContentElement
{
    /**
     * @param string $name Used for the content type and, with the first letter in uppercase, the template name
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param array<string, array> $fields Input from the editor. Name => "label", "description", and TCA configuration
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

            if ($field === 'singleViewPage' || !$isComplete) {
                throw new \InvalidArgumentException(
                    'Field "' . $field . '" needs a "label" and a "type", and cannot be called "singleViewPage".',
                    1767267833
                );
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'icon' => $this->icon,
            'group' => $this->group,
            'fields' => $this->fields,
            'isList' => false,
            'template' => $this->getTemplate(),
            'cacheLifetime' => $this->cacheLifetime,
            'pagination' => [],
            'singleView' => [],
        ];
    }

    protected function getTemplate(): string
    {
        return $this->template !== '' ? $this->template : ucfirst($this->name);
    }
}
