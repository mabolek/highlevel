<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Context\ContentElementContext;

final readonly class ElementData
{
    public function __invoke(ContentElementContext $context): array
    {
        return $context->getInput();
    }
}
