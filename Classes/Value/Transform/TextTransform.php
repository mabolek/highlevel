<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;

/**
 * Changes a text. Each class does one thing, so that the order is only decided by "!Steps".
 *
 * The result may only depend on the arguments, because it is cached without looking at the context.
 */
abstract readonly class TextTransform implements ValueProvider
{
    public function __construct(
        private string|ValueProvider $value,
    ) {
    }

    final public function resolve(Context $context): string|int|float
    {
        return $this->transform(ValueResolver::text($this->value, $context), $context);
    }

    /**
     * @param Context $context Only for arguments that are values themselves
     */
    abstract protected function transform(string $value, Context $context): string|int|float;
}
