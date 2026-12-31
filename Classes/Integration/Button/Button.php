<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Integration\InputFields;
use Mabolek\Highlevel\Integration\IntegrationAttribute;

/**
 * A button outside of a form. The list modules show it in the row, and everything with a context menu shows it there.
 */
abstract readonly class Button implements IntegrationAttribute
{
    /**
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $field The field that is filled with the value. If it is empty, nothing is saved, and the
     *     editor sees the value as a message.
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param bool $confirm Whether editors are asked before existing texts are replaced
     * @param bool $recursive Whether everything in subfolders or subpages is included
     * @param array<string, array> $fields What to ask the editor before the button is used. Name => "label", "type",
     *     "description", "default", and "items" for "select"
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $label,
        public string $field,
        public string $icon,
        public bool $confirm,
        public bool $recursive,
        public array $fields,
    ) {
        if (preg_match('/^\w*$/', $field) !== 1) {
            throw new \InvalidArgumentException(
                '"field" must be the name of one field without the table, but it is "' . $field . '".',
                1767267899
            );
        }

        InputFields::validate($fields, InputFields::BUTTON_TYPES, InputFields::BUTTON_KEYS);
    }

    public function toArray(): array
    {
        return [
            'kind' => static::class,
            'label' => $this->label,
            'field' => $this->field,
            'icon' => $this->icon,
            'confirm' => $this->confirm,
            'recursive' => $this->recursive,
            'fields' => $this->fields,
        ];
    }
}
