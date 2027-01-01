<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

/**
 * Lets a class with an __invoke() method be used as the value of a content element or dashboard widget.
 */
final readonly class InvokableValue implements ValueProvider
{
    /**
     * @param list<string> $parameters The parameter types of __invoke()
     */
    public function __construct(
        private ArgumentResolver $argumentResolver,
        private object $object,
        private array $parameters,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        return ($this->object)(...$this->argumentResolver->resolve($this->parameters, $context, ''));
    }
}
