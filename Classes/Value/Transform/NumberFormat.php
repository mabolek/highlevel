<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Formats a number for people.
 */
#[YamlValue('NumberFormat')]
final readonly class NumberFormat implements ValueTransformer
{
    public function __construct(
        private int $decimals = 0,
        private string $decimalPoint = '.',
        private string $thousandsSeparator = ',',
    ) {
    }

    public function __invoke(string $value): string
    {
        return number_format((float)$value, $this->decimals, $this->decimalPoint, $this->thousandsSeparator);
    }
}
