<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\ElementContext;

/**
 * The number of items on each page of a list with pagination.
 */
#[YamlObject('ItemsPerPage')]
final readonly class ItemsPerPage implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): int
    {
        return $context instanceof ElementContext ? $context->itemsPerPage : 0;
    }

    public function getCacheKeyPart(Context $context): string
    {
        return (string)$this->resolve($context);
    }
}
