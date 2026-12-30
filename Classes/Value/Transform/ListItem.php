<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Takes one item from a text that is a list.
 */
#[YamlValue('ListItem')]
final readonly class ListItem extends TextTransform
{
    /**
     * @param int $index Starts with 0. Negative numbers count from the end.
     */
    public function __construct(
        string|ValueProvider $value,
        private int $index,
        private string $separator = ',',
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        $items = $this->separator === '' ? [$value] : explode($this->separator, $value);

        return $items[$this->index < 0 ? count($items) + $this->index : $this->index] ?? '';
    }
}
