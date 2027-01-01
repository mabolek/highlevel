<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Ends everything, including the steps around it, and changes nothing. This is not an error.
 */
#[YamlValue('StopQuietly')]
final readonly class StopQuietly implements ValueProvider
{
    public function resolve(Context $context): never
    {
        throw new StopQuietlyException();
    }
}
