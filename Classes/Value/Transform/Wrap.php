<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Adds text before and after. Spaces are kept.
 */
#[YamlValue('Wrap')]
final readonly class Wrap extends TextTransform
{
    public function __construct(
        string|ValueProvider $value,
        private string|ValueProvider $before = '',
        private string|ValueProvider $after = '',
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return ValueResolver::text($this->before, $context) . $value . ValueResolver::text($this->after, $context);
    }
}
