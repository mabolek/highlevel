<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Takes one item from a text that is a list.
 */
#[YamlValue('ListItem')]
final readonly class ListItem implements ValueTransformer
{
    /**
     * @param int $index Starts with 0. Negative numbers count from the end.
     */
    public function __construct(
        private int $index,
        private string $separator = ',',
    ) {
    }

    public function __invoke(string $value): string
    {
        $items = $this->separator === '' ? [$value] : explode($this->separator, $value);

        return $items[$this->index < 0 ? count($items) + $this->index : $this->index] ?? '';
    }
}
