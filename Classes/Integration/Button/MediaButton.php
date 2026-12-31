<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

/**
 * A button for files and folders in the Media module. For a folder, it is used for all files in it.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class MediaButton extends Button
{
    /**
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $field The field of the metadata that is filled with the value. If it is empty, nothing is saved,
     *     and the editor sees the value as a message.
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param bool $confirm Whether editors are asked before existing texts are replaced
     * @param list<string> $fileExtensions Only for these files
     * @param bool $recursive Whether files in subfolders are included
     * @param array<string, array> $fields What to ask the editor first. Name => "label", "type", "description",
     *     "default", "required", and "items" for "select"
     */
    public function __construct(
        string $label,
        string $field = '',
        string $icon = 'actions-bolt',
        bool $confirm = true,
        public array $fileExtensions = [],
        bool $recursive = true,
        array $fields = [],
    ) {
        parent::__construct($label, $field, $icon, $confirm, $recursive, $fields);
    }

    public function toArray(): array
    {
        return [
            ...parent::toArray(),
            'tables' => ['sys_file_metadata'],
            'fileExtensions' => array_map(strtolower(...), $this->fileExtensions),
        ];
    }
}
