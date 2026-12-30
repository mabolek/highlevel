<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Adds a <br> before every line break.
 */
#[YamlValue('Nl2Br')]
final readonly class Nl2Br extends TextTransform
{
    protected function transform(string $value, Context $context): string
    {
        return nl2br($value, false);
    }
}
