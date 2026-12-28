<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Integration\IconFiles;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;

final readonly class RegisterFieldButtonIcons
{
    public function __construct(
        private FieldButtonRegistry $registry,
        private IconFiles $iconFiles,
    ) {
    }

    #[AsEventListener('highlevel/field-buttons/icons')]
    public function __invoke(BootCompletedEvent $event): void
    {
        foreach ($this->registry->all() as $identifier => $button) {
            $this->iconFiles->register($identifier, $button['icon']);
        }
    }
}
