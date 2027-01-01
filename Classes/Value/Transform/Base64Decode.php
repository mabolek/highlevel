<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Decodes a text, for example an image from an AI service. Also works for "data:" addresses.
 */
#[YamlValue('Base64Decode')]
final readonly class Base64Decode implements ValueTransformer
{
    public function __invoke(string $value): string
    {
        $decoded = base64_decode((string)preg_replace('/^data:[^,]*;base64,/', '', $value), true);

        if ($decoded === false) {
            throw new LocalizedException('The text is not encoded with Base64.', 1767267909);
        }

        return $decoded;
    }
}
