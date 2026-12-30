<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Settings\ExtensionSetting;

/**
 * Turns an invokable class into a button next to one or more backend form fields.
 *
 * The class receives what its __invoke() parameters ask for and returns the new field value.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class FieldButton
{
    /**
     * @param string|list<string>|ExtensionSetting $field "table.field" targets, or a setting with a comma-separated
     *     list of them. "*" replaces a table or a field and only matches editable plain text fields.
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param bool $confirm Whether editors are asked before an existing text is replaced
     * @param list<string> $fileExtensions Only for these files, if the field belongs to file metadata or references
     */
    public function __construct(
        public string|array|ExtensionSetting $field,
        public string $label,
        public string $icon = 'actions-bolt',
        public bool $confirm = true,
        public array $fileExtensions = [],
    ) {
    }

    public function toArray(): array
    {
        return [
            'fields' => $this->field instanceof ExtensionSetting ? [] : (array)$this->field,
            'setting' => $this->field instanceof ExtensionSetting
                ? [$this->field->extensionKey, $this->field->setting]
                : [],
            'label' => $this->label,
            'icon' => $this->icon,
            'confirm' => $this->confirm,
            'fileExtensions' => array_map(strtolower(...), $this->fileExtensions),
        ];
    }
}
