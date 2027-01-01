<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Takes a part of a text.
 */
#[YamlValue('Substring')]
final readonly class Substring implements ValueTransformer
{
    /**
     * @param int $start Starts with 0. Negative numbers count from the end.
     * @param int|null $length All characters up to the end by default
     */
    public function __construct(
        private int $start = 0,
        private ?int $length = null,
    ) {
    }

    public function __invoke(string $value): string
    {
        return mb_substr($value, $this->start, $this->length);
    }
}
