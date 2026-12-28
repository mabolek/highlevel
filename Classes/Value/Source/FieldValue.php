<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlObject;

#[YamlObject('FieldValue')]
final readonly class FieldValue implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): string
    {
        return $context instanceof FieldContext ? $context->getValue() : '';
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
