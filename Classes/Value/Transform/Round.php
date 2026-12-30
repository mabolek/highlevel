<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Transform\Option\RoundingMode;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Rounds a number.
 */
#[YamlValue('Round')]
final readonly class Round extends TextTransform
{
    public function __construct(
        string|ValueProvider $value,
        private int $decimals = 0,
        private RoundingMode $mode = RoundingMode::Nearest,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): int|float
    {
        $factor = 10 ** $this->decimals;

        $number = match ($this->mode) {
            RoundingMode::Nearest => round((float)$value, $this->decimals),
            RoundingMode::Up => ceil((float)$value * $factor) / $factor,
            RoundingMode::Down => floor((float)$value * $factor) / $factor,
        };

        return $this->decimals > 0 ? $number : (int)$number;
    }
}
