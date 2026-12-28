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
        $variables = get_object_vars($context);
        unset($variables['request']);

        return serialize([
            $variables,
            $context->request->getAttribute('site')?->getIdentifier(),
            $context->request->getAttribute('language')?->getLanguageId(),
        ]);
    }
}
