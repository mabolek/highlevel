<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Integration\Field\FieldAttribute;
use Mabolek\Highlevel\Integration\InputFields;
use Mabolek\Highlevel\Settings\ExtensionSetting;

/**
 * Turns an invokable class into a button next to one or more backend form fields.
 *
 * The class receives what its __invoke() parameters ask for and returns the new text, or a file for a field with files.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class FieldButton extends FieldAttribute
{
    /**
     * @param string|list<string>|ExtensionSetting $field "table.field" targets, or a setting with a comma-separated
     *     list of them. "*" replaces a table or a field and only matches editable plain text fields.
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param bool $confirm Whether editors are asked before an existing text is replaced
     * @param list<string> $fileExtensions Only for these files, if the field belongs to file metadata or references
     * @param array<string, array> $fields What to ask the editor before the button is used. Name => "label", "type",
     *     "description", "default", "required", and "items" for "select"
     */
    public function __construct(
        string|array|ExtensionSetting $field,
        string $label,
        public string $icon = 'actions-bolt',
        public bool $confirm = true,
        array $fileExtensions = [],
        public array $fields = [],
    ) {
        parent::__construct($field, $label, $fileExtensions);

        InputFields::validate($fields, InputFields::BUTTON_TYPES, InputFields::BUTTON_KEYS);
    }

    public function toArray(): array
    {
        return [
            ...parent::toArray(),
            'icon' => $this->icon,
            'confirm' => $this->confirm,
            'fields' => $this->fields,
        ];
    }
}
