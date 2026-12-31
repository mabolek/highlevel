<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Context\DashboardWidgetContext;
use Mabolek\Highlevel\Integration\DashboardWidget\DashboardWidget;
use TYPO3\CMS\Core\Core\Environment;

#[DashboardWidget(
    label: 'Free Disk Space',
    group: 'systemInfo',
    fields: ['decimals' => ['label' => 'Decimals', 'type' => 'number', 'default' => 1]]
)]
final readonly class DiskSpace
{
    public function __invoke(DashboardWidgetContext $context): string
    {
        $gigabytes = disk_free_space(Environment::getProjectPath()) / 1024 ** 3;

        return number_format($gigabytes, $context->getInput()['decimals']) . ' GB';
    }
}
