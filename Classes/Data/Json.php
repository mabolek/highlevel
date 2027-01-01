<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Data;

final class Json
{
    /**
     * @throws InvalidDataException
     */
    public static function encode(mixed $value): string
    {
        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION
            );
        } catch (\JsonException $exception) {
            throw new InvalidDataException(
                'This cannot be written as JSON: ' . $exception->getMessage() . '.',
                1767267934
            );
        }
    }

    /**
     * @return mixed Objects become arrays
     * @throws InvalidDataException
     */
    public static function decode(string $json): mixed
    {
        try {
            return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new InvalidDataException('This is not JSON.', 1767267935);
        }
    }
}
