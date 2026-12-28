<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;

final readonly class CustomValue implements ValueProvider
{
    public function resolve(Context $context): string
    {
        return $context->getTable();
    }
}
