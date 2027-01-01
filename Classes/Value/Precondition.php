<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

/**
 * For ValueProviders and ValueTransformers that can know early that they will fail. They are asked before any other
 * value is loaded, so that no service is paid for nothing.
 */
interface Precondition
{
    /**
     * @throws \RuntimeException
     */
    public function checkPrecondition(Context $context): void;
}
