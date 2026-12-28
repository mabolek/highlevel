<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Context\Context;

/**
 * Wraps another value and encodes it.
 */
#[YamlObject('Base64Encode')]
final readonly class Base64Encode implements ValueProvider
{
    public function __construct(
        private string|ValueProvider $value,
    ) {
    }

    public function resolve(Context $context): string
    {
        return base64_encode(ValueResolver::text($this->value, $context));
    }
}
