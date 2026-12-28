<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Cache;

use Mabolek\Highlevel\Context\Context;

/**
 * The safe choice when it is unknown what a value depends on: everything it can see.
 */
final readonly class WholeContext implements CacheKeyPart
{
    public function getCacheKeyPart(Context $context): string
    {
        return serialize([
            $context->toArray(),
            $context->getRequest()->getAttribute('site')?->getIdentifier(),
            $context->getRequest()->getAttribute('language')?->getLanguageId(),
        ]);
    }
}
