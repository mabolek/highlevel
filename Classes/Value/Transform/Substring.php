<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Takes a part of a text.
 */
#[YamlValue('Substring')]
final readonly class Substring extends TextTransform
{
    /**
     * @param int $start Starts with 0. Negative numbers count from the end.
     * @param int|null $length All characters up to the end by default
     */
    public function __construct(
        string|ValueProvider $value,
        private int $start = 0,
        private ?int $length = null,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return mb_substr($value, $this->start, $this->length);
    }
}
