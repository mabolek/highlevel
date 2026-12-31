<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\DashboardWidget;

use Mabolek\Highlevel\Integration\IconFiles;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;

final readonly class RegisterDashboardWidgetIcons
{
    /**
     * @param array<string, string> $icons Identifier => icon. Filled at container build time by DashboardWidgetPass.
     */
    public function __construct(
        private IconFiles $iconFiles,
        private array $icons = [],
    ) {
    }

    #[AsEventListener('highlevel/dashboard-widgets/icons')]
    public function __invoke(BootCompletedEvent $event): void
    {
        foreach ($this->icons as $identifier => $icon) {
            $this->iconFiles->register($identifier, $icon);
        }
    }
}
