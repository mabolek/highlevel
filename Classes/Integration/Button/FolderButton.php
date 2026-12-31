<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

/**
 * A button for folders in the Media module that is used once, for example to add a file. To use every file in a folder,
 * see MediaButton.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class FolderButton extends Button
{
    /**
     * @param string $label Plain text or a translation domain / LLL reference
     * @param string $icon Icon identifier or EXT: path to an image file
     * @param array<string, array> $fields What to ask the editor first. Name => "label", "type", "description",
     *     "default", "required", and "items" for "select"
     */
    public function __construct(string $label, string $icon = 'actions-bolt', array $fields = [])
    {
        parent::__construct($label, '', $icon, false, false, $fields);
    }

    public function toArray(): array
    {
        return [...parent::toArray(), 'tables' => ['sys_file'], 'fileExtensions' => []];
    }
}
