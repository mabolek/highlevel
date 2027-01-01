<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Data\Json;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns JSON into an array.
 */
#[YamlValue('JsonDecode')]
final readonly class JsonDecode implements ValueTransformer
{
    public function __invoke(string $value): mixed
    {
        return Json::decode($value);
    }
}
