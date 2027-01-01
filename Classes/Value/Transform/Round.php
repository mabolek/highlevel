<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\Transform\Option\RoundingMode;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Rounds a number.
 */
#[YamlValue('Round')]
final readonly class Round implements ValueTransformer
{
    public function __construct(
        private int $decimals = 0,
        private RoundingMode $mode = RoundingMode::Nearest,
    ) {
    }

    public function __invoke(string $value): int|float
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
