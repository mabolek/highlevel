<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Cache;

use Mabolek\Highlevel\Context\Context;

/**
 * For ValueProviders that read something from outside their arguments, such as the content element or a database.
 * Tells "!Cache" when the result can be different, without doing the actual work.
 *
 * A ValueProvider in #[YamlObject] that does not implement this is cached separately for each record.
 */
interface CacheKeyPart
{
    public function getCacheKeyPart(Context $context): string;
}
