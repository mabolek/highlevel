<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Formats a date or a timestamp. Nothing stays nothing.
 */
#[YamlValue('Date')]
final readonly class Date extends TextTransform
{
    /**
     * @param string|ValueProvider $format See https://www.php.net/manual/datetime.format.php
     * @param string $modify For example "+1 week"
     */
    public function __construct(
        string|ValueProvider $value,
        private string|ValueProvider $format,
        private string $modify = '',
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        if (trim($value) === '') {
            return '';
        }

        return date(ValueResolver::text($this->format, $context), Timestamp::parse($value, $this->modify));
    }
}
