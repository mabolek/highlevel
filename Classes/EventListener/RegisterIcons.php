<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\EventListener;

use Mabolek\Highlevel\Registry\ContentElementRegistry;
use Mabolek\Highlevel\Registry\FieldButtonRegistry;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;
use TYPO3\CMS\Core\Imaging\IconRegistry;

/**
 * Registers icon files used by buttons and content elements. Must stay separate from the TCA listeners: the core does
 * not allow IconRegistry to be instantiated before booting has completed.
 */
final readonly class RegisterIcons
{
    public function __construct(
        private FieldButtonRegistry $registry,
        private ContentElementRegistry $contentElementRegistry,
        private IconRegistry $iconRegistry,
    ) {
    }

    #[AsEventListener('highlevel/icons')]
    public function registerIcons(BootCompletedEvent $event): void
    {
        foreach ($this->registry->all() as $identifier => $button) {
            $this->register($identifier, $button['icon']);
        }

        foreach ($this->contentElementRegistry->all() as $contentType => $element) {
            $this->register('highlevel-' . $contentType, $element['icon']);
        }
    }

    private function register(string $identifier, string $icon): void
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
