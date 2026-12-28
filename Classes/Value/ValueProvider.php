<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

/**
 * A value that is only known when it is used, such as when a button is clicked or a page is rendered.
 */
interface ValueProvider
{
    public function resolve(Context $context): mixed;
}
