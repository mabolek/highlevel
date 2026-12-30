<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Removes HTML tags.
 */
#[YamlValue('StripHtml')]
final readonly class StripHtml extends TextTransform
{
    protected function transform(string $value, Context $context): string
    {
        return strip_tags($value);
    }
}
