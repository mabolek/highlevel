<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

/**
 * A button for the records of a table, including pages in the page tree.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class RecordButton extends Button
{
    /**
     * @param string|list<string> $table One or more tables
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $field The field that is filled with the value. If it is empty, nothing is saved,
     *     and the editor sees the value as a message.
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param bool $confirm Whether editors are asked before existing texts are replaced
     * @param bool $recursive Only for pages: whether subpages are included
     * @param array<string, array> $fields What to ask the editor first. Name => "label", "type", "description",
     *     "default", "required", and "items" for "select"
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string|array $table,
        string $label,
        string $field = '',
        string $icon = 'actions-bolt',
        bool $confirm = true,
        bool $recursive = false,
        array $fields = [],
    ) {
        parent::__construct($label, $field, $icon, $confirm, $recursive, $fields);

        if ($recursive && !in_array('pages', (array)$table, true)) {
            throw new \InvalidArgumentException('"recursive" only works with the table "pages".', 1767267908);
        }
    }

    public function toArray(): array
    {
        return [...parent::toArray(), 'tables' => array_values((array)$this->table), 'fileExtensions' => []];
    }
}
