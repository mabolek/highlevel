<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

/**
 * Combines a ValueTransformer with the value that it transforms. This is what a transformer in YAML becomes.
 */
final readonly class TransformedValue implements ValueProvider, Precondition
{
    /**
     * @param list<string> $types What the transformer can work with, see ValueType
     */
    public function __construct(
        private ValueTransformer $transformer,
        private mixed $value,
        private array $types,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        $this->checkPrecondition($context);
        $value = ValueType::convert(ValueResolver::resolve($this->value, $context), $this->types);

        return ($this->transformer)($value, $context);
    }

    public function checkPrecondition(Context $context): void
    {
        foreach ([$this->transformer, $this->value] as $object) {
            if ($object instanceof Precondition) {
                $object->checkPrecondition($context);
            }
        }
    }
}
