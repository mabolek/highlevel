<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source\Pagination;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\PaginationContext;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * The number of items on each page of a list with pagination.
 */
#[YamlValue('ItemsPerPage')]
final readonly class ItemsPerPage implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): int
    {
        return $context instanceof PaginationContext ? $context->getItemsPerPage() : 0;
    }

    public function getCacheKeyPart(Context $context): string
    {
        return (string)$this->resolve($context);
    }
}
