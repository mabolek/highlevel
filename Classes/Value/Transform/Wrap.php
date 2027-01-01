<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Adds text before and after. Spaces are kept.
 */
#[YamlValue('Wrap')]
final readonly class Wrap implements ValueTransformer
{
    public function __construct(
        private string|ValueProvider $before = '',
        private string|ValueProvider $after = '',
    ) {
    }

    public function __invoke(string $value, Context $context): string
    {
        return ValueResolver::text($this->before, $context) . $value . ValueResolver::text($this->after, $context);
    }
}
