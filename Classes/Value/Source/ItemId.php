<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlObject;

/**
 * The identifier of the item a single view page shows.
 */
#[YamlObject('ItemId')]
final readonly class ItemId implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): string
    {
        return $context instanceof ContentElementContext ? $context->getItemId() : '';
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
