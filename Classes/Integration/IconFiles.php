<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

use TYPO3\CMS\Core\Imaging\IconRegistry;

/**
 * Lets integrations use the path of an image file as their icon. Can only be used after booting has completed: the
 * core does not allow IconRegistry to be instantiated earlier, so it must stay separate from listeners that change TCA.
 */
final readonly class IconFiles
{
    public function __construct(
        private IconRegistry $iconRegistry,
    ) {
    }

    /**
     * @param string $icon Ignored if it is not an EXT: path, but the identifier of an icon that already exists
     */
    public function register(string $identifier, string $icon): void
    {
        if (!str_starts_with($icon, 'EXT:')) {
            return;
        }

        $this->iconRegistry->registerIcon(
            $identifier,
            $this->iconRegistry->detectIconProvider($icon),
            ['source' => $icon]
        );
    }
}
