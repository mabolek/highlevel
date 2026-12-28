<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

/**
 * A value that is only known when the button is clicked.
 */
interface ValueProvider
{
    public function resolve(Context $context): mixed;
}
