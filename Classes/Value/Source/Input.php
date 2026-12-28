<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlObject;

/**
 * What the editor entered in a field of the content element.
 */
#[YamlObject('Input')]
final readonly class Input implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private string $name,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        return $context instanceof ContentElementContext ? $context->getInput()[$this->name] ?? '' : '';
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
