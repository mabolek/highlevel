<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\ElementContext;

/**
 * What the editor entered in a field of the content element.
 */
#[YamlObject('Input')]
final readonly class Input implements ValueProvider, CacheKeyPart
{
    public function __construct(
        public string $name,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        return $context instanceof ElementContext ? $context->input[$this->name] ?? '' : '';
    }

    public function getCacheKeyPart(Context $context): string
    {
        return serialize($this->resolve($context));
    }
}
