<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\ValueType;

/**
 * Reads and validates what the __invoke() method of a ValueTransformer asks for and returns.
 */
final readonly class TransformerSignature
{
    /**
     * @param list<string> $input What it can work with, see ValueType
     * @param string $context The context it asks for, or empty
     * @param list<string> $output What it returns, see ValueType
     */
    private function __construct(
        public array $input,
        public string $context,
        public array $output,
    ) {
    }

    /**
     * @param class-string<ValueTransformer> $class
     * @throws \LogicException
     */
    public static function fromClass(string $class): self
    {
        if (!method_exists($class, '__invoke')) {
            throw new \LogicException($class . ' has no __invoke() method.', 1767267802);
        }

        $method = new \ReflectionMethod($class, '__invoke');
        $parameters = $method->getParameters();
        $input = ValueType::fromReflection(($parameters[0] ?? null)?->getType(), false);
        $context = (string)($parameters[1] ?? null)?->getType();
        $output = ValueType::fromReflection($method->getReturnType(), true);

        if (
            $parameters === []
            || $method->getNumberOfRequiredParameters() > 2
            || !ValueType::areSupported($input)
            || (isset($parameters[1]) && !is_a($context, Context::class, true))
        ) {
            throw new \LogicException(
                $class . '::__invoke() must ask for the value first (string, array, File, a combination of them, or '
                . 'mixed), and can ask for a context second.',
                1767267804
            );
        }

        if (!ValueType::areSupported($output)) {
            throw new \LogicException(
                $class . '::__invoke() must return a text, a number, an array, a File, or mixed.',
                1767267803
            );
        }

        return new self($input, $context, $output);
    }
}
