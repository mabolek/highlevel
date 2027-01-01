<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Data\Json;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns everything below it in YAML, or the result of the previous step, into JSON.
 */
#[YamlValue('JsonEncode', usesAllKeys: true)]
final readonly class JsonEncode implements ValueTransformer
{
    public function __invoke(mixed $value): string
    {
        return Json::encode($value);
    }
}
