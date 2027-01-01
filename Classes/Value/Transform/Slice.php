<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Takes some items from a list, such as the first five.
 */
#[YamlValue('Slice')]
final readonly class Slice implements ValueTransformer
{
    /**
     * @param int $offset How many items to skip. A negative number counts from the end.
     * @param int|null $length All items up to the end by default
     */
    public function __construct(
        private int $offset = 0,
        private ?int $length = null,
    ) {
    }

    public function __invoke(array $value): array
    {
        return array_slice($value, $this->offset, $this->length);
    }
}
