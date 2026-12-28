<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlObject;

/**
 * The number of items on all pages before the current one.
 */
#[YamlObject('PageOffset')]
final readonly class PageOffset implements ValueProvider, CacheKeyPart
{
    public function resolve(Context $context): int
    {
        return $context instanceof ContentElementContext
            ? ($context->getPageNumber() - 1) * $context->getItemsPerPage()
            : 0;
    }

    public function getCacheKeyPart(Context $context): string
    {
        return (string)$this->resolve($context);
    }
}
