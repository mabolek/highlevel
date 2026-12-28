<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Backend\ArgumentResolver;
use Mabolek\Highlevel\Context\Context;

/**
 * Lets a class with an __invoke() method be used like any other value. Created for #[YamlObject] classes.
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
        private string|ValueProvider $value = '',
    ) {
    }

    public function resolve(Context $context): mixed
    {
        $value = ValueResolver::text($this->value, $context);

        return ($this->object)(...$this->argumentResolver->resolve($this->parameters, $context, $value));
    }
}
