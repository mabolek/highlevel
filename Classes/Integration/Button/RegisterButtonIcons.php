<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Integration\IconFiles;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;

final readonly class RegisterButtonIcons
{
    public function __construct(
        private ButtonRegistry $registry,
        private IconFiles $iconFiles,
    ) {
    }

    #[AsEventListener('highlevel/buttons/icons')]
    public function __invoke(BootCompletedEvent $event): void
    {
        foreach ($this->registry->all() as $identifier => $button) {
            $this->iconFiles->register(self::getIcon($identifier, 'EXT:'), $button['icon']);
        }
    }

    /**
     * A class can also be a field button with a different icon, so the identifier needs its own prefix.
     */
    public static function getIcon(string $identifier, string $icon): string
    {
        return str_starts_with($icon, 'EXT:') ? 'button-' . $identifier : $icon;
    }
}
