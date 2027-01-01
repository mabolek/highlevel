<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Adds a <br> before every line break.
 */
#[YamlValue('Nl2Br')]
final readonly class Nl2Br implements ValueTransformer
{
    public function __invoke(string $value): string
    {
        return nl2br($value, false);
    }
}
