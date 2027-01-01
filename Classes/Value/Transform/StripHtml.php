<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Removes HTML tags.
 */
#[YamlValue('StripHtml')]
final readonly class StripHtml implements ValueTransformer
{
    public function __invoke(string $value): string
    {
        return strip_tags($value);
    }
}
