<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\ElementContext;

/**
 * The identifier of the item a single view page shows.
 */
#[YamlObject('ItemId')]
final readonly class ItemId implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): string
    {
        return $context instanceof ElementContext ? $context->itemId : '';
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
