<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns a date into the number of seconds since 1970. Nothing stays nothing.
 */
#[YamlValue('Timestamp')]
final readonly class Timestamp implements ValueTransformer
{
    /**
     * @param string $modify For example "+1 week"
     */
    public function __construct(
        private string $modify = '',
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public static function parse(string $value, string $modify): int
    {
        $value = trim($value);
        $timestamp = strtotime(preg_match('/^-?\d+$/', $value) === 1 ? '@' . $value : $value);

        if ($timestamp !== false && $modify !== '') {
            $timestamp = strtotime($modify, $timestamp);
        }

        if ($timestamp === false) {
            throw new LocalizedException(
                '"%s" is not a date.',
                1767267887,
                [trim($value . ' ' . $modify)]
            );
        }

        return $timestamp;
    }

    public function __invoke(string $value): string|int
    {
        return trim($value) === '' ? '' : self::parse($value, $this->modify);
    }
}
