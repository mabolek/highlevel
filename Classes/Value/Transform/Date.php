<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Formats a date or a timestamp. Nothing stays nothing.
 */
#[YamlValue('Date')]
final readonly class Date implements ValueTransformer
{
    /**
     * @param string|ValueProvider $format See https://www.php.net/manual/datetime.format.php
     * @param string $modify For example "+1 week"
     */
    public function __construct(
        private string|ValueProvider $format,
        private string $modify = '',
    ) {
    }

    public function __invoke(string $value, Context $context): string
    {
        if (trim($value) === '') {
            return '';
        }

        return date(ValueResolver::text($this->format, $context), Timestamp::parse($value, $this->modify));
    }
}
