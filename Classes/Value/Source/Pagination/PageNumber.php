<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source\Pagination;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\PaginationContext;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * The current page of a list with pagination, for services that split the list themselves.
 */
#[YamlValue('PageNumber')]
final readonly class PageNumber implements ValueProvider, CacheKeyPart
{
    /**
     * @param int $first The number that the service uses for the first page, usually 0 or 1
     */
    public function __construct(
        private int $first = 1,
    ) {
    }

    public function resolve(Context $context): int
    {
        return $context instanceof PaginationContext ? $context->getPageNumber() - 1 + $this->first : 0;
    }

    public function getCacheKeyPart(Context $context): string
    {
        return (string)$this->resolve($context);
    }
}
