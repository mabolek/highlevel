<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Context\DashboardWidgetContext;
use Mabolek\Highlevel\Integration\DashboardWidget\DashboardWidget;

#[DashboardWidget('Greeting', fields: ['name' => ['label' => 'Name', 'type' => 'input', 'default' => 'you']])]
#[DashboardWidget('Second Greeting', fields: ['name' => ['label' => 'Name', 'type' => 'input', 'default' => 'all']])]
final readonly class Greeting
{
    public function __invoke(DashboardWidgetContext $context): string
    {
        return 'Hello <' . $context->getInput()['name'] . '>';
    }
}
