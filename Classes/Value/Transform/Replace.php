<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Replaces a part of a text.
 */
#[YamlValue('Replace')]
final readonly class Replace extends TextTransform
{
    /**
     * @param bool $regularExpression Whether $search is a regular expression with delimiters, such as "/\s+/"
     */
    public function __construct(
        string|ValueProvider $value,
        private string|ValueProvider $search,
        private string|ValueProvider $replace = '',
        private bool $regularExpression = false,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        $search = ValueResolver::text($this->search, $context);
        $replace = ValueResolver::text($this->replace, $context);

        if (!$this->regularExpression) {
            return str_replace($search, $replace, $value);
        }

        // phpcs:ignore Generic.PHP.NoSilencedErrors -- PHP only has a warning for this, and it is handled here.
        return @preg_replace($search, $replace, $value) ?? throw new \RuntimeException(
            'The regular expression "' . $search . '" is wrong or too complicated for this text.',
            1767267889
        );
    }
}
