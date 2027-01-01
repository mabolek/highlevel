<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Condition;

use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Whether a regular expression finds something in a text.
 */
#[YamlValue('Matches')]
final readonly class Matches implements ValueTransformer
{
    /**
     * @param string $pattern With delimiters, such as "/^\d+$/"
     */
    public function __construct(
        private string $pattern,
    ) {
    }

    public function __invoke(string $value): bool
    {
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- PHP only has a warning for this, and it is handled here.
        $result = @preg_match($this->pattern, $value);

        return $result !== false ? $result === 1 : throw new LocalizedException(
            'The regular expression "%s" is wrong or too complicated for this text.',
            1767267947,
            [$this->pattern]
        );
    }
}
