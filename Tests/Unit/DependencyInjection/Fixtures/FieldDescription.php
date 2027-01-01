<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\ValueTransformer;

final readonly class FieldDescription implements ValueTransformer
{
    public function __invoke(string $value, FieldContext $context): string
    {
        return $context->getField() . $value;
    }
}
