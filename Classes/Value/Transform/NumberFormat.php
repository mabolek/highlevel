<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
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
        private string|ValueProvider $decimalPoint = '.',
        private string|ValueProvider $thousandsSeparator = ',',
    ) {
    }

    public function __invoke(string $value, Context $context): string
    {
        return number_format(
            (float)$value,
            $this->decimals,
            ValueResolver::text($this->decimalPoint, $context),
            ValueResolver::text($this->thousandsSeparator, $context)
        );
    }
}
