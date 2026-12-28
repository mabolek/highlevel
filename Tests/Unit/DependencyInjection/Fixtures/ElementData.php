<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Context\ElementContext;

final readonly class ElementData
{
    public function __invoke(ElementContext $context): array
    {
        return $context->input;
    }
}
