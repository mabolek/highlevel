<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;

#[YamlObject('FieldValue')]
final readonly class FieldValue implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): string
    {
        return $context instanceof FieldContext ? $context->value : '';
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
