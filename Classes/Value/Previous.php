<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;

/**
 * The result of the previous step in Steps. In the first step, it is the current value of the field, or empty
 * in a content element.
 */
#[YamlObject('Previous')]
final readonly class Previous implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): mixed
    {
        return $context->previous ?? ($context instanceof FieldContext ? $context->value : '');
    }

    public function getCacheKeyPart(Context $context): string
    {
        return serialize($this->resolve($context));
    }
}
