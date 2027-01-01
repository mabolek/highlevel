<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Data\NestedArray;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Gets one part of an array.
 */
#[YamlValue('Extract')]
final readonly class Extract implements ValueTransformer
{
    /**
     * @param string $path Dot-delimited, such as "data.events.0.name"
     */
    public function __construct(
        private string $path,
    ) {
    }

    public function __invoke(array $value): mixed
    {
        return (new NestedArray($value))->get($this->path);
    }
}
