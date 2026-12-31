<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Integration\IntegrationAttribute;
use Mabolek\Highlevel\Settings\ExtensionSetting;

/**
 * What everything that belongs to a form field has in common.
 */
abstract readonly class FieldAttribute implements IntegrationAttribute
{
    /**
     * @param string|list<string>|ExtensionSetting $field "table.field" targets, or a setting with a comma-separated
     *     list of them. "*" replaces a table or a field and only matches editable plain text fields.
     * @param string $label Plain text or a translation domain / LLL reference
     * @param list<string> $fileExtensions Only for these files, if the field belongs to file metadata or references
     */
    public function __construct(
        public string|array|ExtensionSetting $field,
        public string $label,
        public array $fileExtensions = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'kind' => static::class,
            'targets' => $this->field instanceof ExtensionSetting ? [] : (array)$this->field,
            'setting' => $this->field instanceof ExtensionSetting
                ? [$this->field->extensionKey, $this->field->setting]
                : [],
            'label' => $this->label,
            'fileExtensions' => array_map(strtolower(...), $this->fileExtensions),
        ];
    }
}
