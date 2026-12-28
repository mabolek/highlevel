<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Context\FieldContext;

final readonly class FieldInformation
{
    public function __invoke(FieldContext $context): string
    {
        return $context->getField();
    }
}
