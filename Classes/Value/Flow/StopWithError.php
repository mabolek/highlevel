<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Ends everything, including the steps around it, and shows a message.
 */
#[YamlValue('StopWithError')]
final readonly class StopWithError implements ValueProvider
{
    /**
     * @param mixed $message A text or a ValueProvider
     */
    public function __construct(
        private mixed $message,
    ) {
    }

    public function resolve(Context $context): never
    {
        throw new StopWithErrorException(ValueResolver::text($this->message, $context));
    }
}
