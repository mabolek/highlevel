<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Value\ValueTransformer;

final readonly class ElementData implements ValueTransformer
{
    public function __invoke(mixed $value, ContentElementContext $context): array
    {
        return [$value, $context->getInput()];
    }
}
