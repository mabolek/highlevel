<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Formats a number for people.
 */
#[YamlValue('NumberFormat')]
final readonly class NumberFormat extends TextTransform
{
    public function __construct(
        string|ValueProvider $value,
        private int $decimals = 0,
        private string $decimalPoint = '.',
        private string $thousandsSeparator = ',',
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return number_format((float)$value, $this->decimals, $this->decimalPoint, $this->thousandsSeparator);
    }
}
