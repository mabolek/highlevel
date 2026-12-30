<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Turns a date into the number of seconds since 1970. Nothing stays nothing.
 */
#[YamlValue('Timestamp')]
final readonly class Timestamp extends TextTransform
{
    /**
     * @param string $modify For example "+1 week"
     */
    public function __construct(
        string|ValueProvider $value,
        private string $modify = '',
    ) {
        parent::__construct($value);
    }

    /**
     * @throws \RuntimeException
     */
    public static function parse(string $value, string $modify): int
    {
        $value = trim($value);
        $timestamp = strtotime(preg_match('/^-?\d+$/', $value) === 1 ? '@' . $value : $value);

        if ($timestamp !== false && $modify !== '') {
            $timestamp = strtotime($modify, $timestamp);
        }

        if ($timestamp === false) {
            throw new \RuntimeException('"' . trim($value . ' ' . $modify) . '" is not a date.', 1767267887);
        }

        return $timestamp;
    }

    protected function transform(string $value, Context $context): string|int
    {
        return trim($value) === '' ? '' : self::parse($value, $this->modify);
    }
}
