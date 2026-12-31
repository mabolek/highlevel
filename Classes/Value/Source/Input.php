<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\InputContext;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * What somebody entered in a field of the content element or dashboard widget, or after clicking a button.
 */
#[YamlValue('Input')]
final readonly class Input implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private string $name,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        return $context instanceof InputContext ? $context->getInput()[$this->name] ?? '' : '';
    }

    public function getCacheKeyPart(Context $context): string
    {
        return serialize($this->resolve($context));
    }

    public function getName(): string
    {
        return $this->name;
    }
}
