<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Integration\IconFiles;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;

final readonly class RegisterContentElementIcons
{
    public function __construct(
        private ContentElementRegistry $registry,
        private IconFiles $iconFiles,
    ) {
    }

    #[AsEventListener('highlevel/content-elements/icons')]
    public function __invoke(BootCompletedEvent $event): void
    {
        foreach ($this->registry->all() as $contentType => $element) {
            $this->iconFiles->register('highlevel-' . $contentType, $element['icon']);
        }
    }
}
