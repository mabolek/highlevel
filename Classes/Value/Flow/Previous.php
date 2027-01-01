<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Data\NestedArray;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * The result of the previous step in Steps. In the first step, it is the current value of the field, or empty
 * in a content element.
 */
#[YamlValue('Previous')]
final readonly class Previous implements ValueProvider, CacheKeyPart
{
    /**
     * @param string $path Dot-delimited path, if the result is a list or an object
     */
    public function __construct(
        private string $path = '',
    ) {
    }

    public function resolve(Context $context): mixed
    {
        $previous = $context->getPrevious() ?? ($context instanceof FieldContext ? $context->getValue() : '');

        return $this->path === '' ? $previous : (new NestedArray((array)$previous))->get($this->path);
    }

    public function getCacheKeyPart(Context $context): string
    {
        return serialize($this->resolve($context));
    }
}
