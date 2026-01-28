<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

use Mabolek\Highlevel\Instruction\Callback\GenericCallback;

/**
 * Functionality relating to handling types that could be string or callable.
 */
trait CompositeTypeTrait
{
    /**
     * Returns the given closure bound to this callback and with $this as the context.
     *
     * @param string|callable|\Closure|GenericCallback $closure The user-defined closure to bind and set the context for.
     * @return \Closure|GenericCallback
     */
    protected function strictBind(string|callable|\Closure|GenericCallback $closure): \Closure|GenericCallback
    {
        $closure = $this->sanitizeCallable($closure);

        if ($closure instanceof GenericCallback) {
            return $this->prepareGenericCallback($closure);
        }

        if (!$closure instanceof \Closure) {
            $closure = \Closure::fromCallable($closure);
        }

        return $closure->bindTo($this, $this);
    }

    /**
     * Like self::strictBind(), but also allows scalars and arrays by wrapping them in closures that return the scalar value.
     *
     * @param mixed $candidate A user-defined closure to bind and set the context for.
     * @return \Closure|GenericCallback
     */
    protected function forgivingBind(mixed $candidate): \Closure|GenericCallback
    {
        $candidate = $this->forgivingInvokableObjectFromClassName($candidate) ?? $candidate;

        if ($this->isNonCallableAndNonUserDefinedFunctionName($candidate)) {
            // Non-callable values and non-user-defined function names are considered scalars.
            $candidate = fn(...$arguments) => $candidate;
        }

        return $this->strictBind($candidate); // @phpstan-ignore argument.type
    }

    /**
     * Takes a fully qualified class name and returns it as an invokable object if possible, or null otherwise.
     */
    protected function invokableObjectFromClassName(string $fqcn): ?callable
    {
        if (!class_exists($fqcn)) {
            return null;
        }

        $closure = new $fqcn();

        if (!is_callable($closure)) {
            return null;
        }

        return $closure;
    }

    /**
     * Like self::invokableObjectFromClassName(), but also allows other input than string, in which case null is
     * returned.
     */
    protected function forgivingInvokableObjectFromClassName(mixed $fqcn): ?callable
    {
        if (!is_string($fqcn)) {
            return null;
        }

        return $this->invokableObjectFromClassName($fqcn);
    }

    /**
     * @param GenericCallback $closure
     * @return GenericCallback
     */
    protected function prepareGenericCallback(GenericCallback $closure): GenericCallback
    {
        $closure->setInstruction($this->getInstruction());

        if (!is_callable($closure)) {
            throw new \UnexpectedValueException(
                'The given object of class ' . $closure::class . ' is an instance of '
                . GenericCallback::class . ' but is not callable.',
                1769101164695
            );
        }

        return $closure;
    }

    /**
     * Wrap strings that could be non-user-defined function names in an anonymous function, so they won't be executed as
     * function names. Only user-defined function names are allowed.
     *
     * @param callable|string $closure
     * @return callable
     */
    protected function sanitizeCallable(
        callable|string $closure
    ): callable {
        if ($this->isNonUserDefinedFunctionName($closure)) {
            return fn(...$arguments) => $closure;
        }

        if (is_string($closure) && class_exists($closure)) {
            $closure = new $closure();
        }

        if (is_callable($closure)) {
            return $closure;
        }

        throw new \UnexpectedValueException(
            'The given value is not a callable.',
            1769101747028
        );
    }

    /**
     * @param mixed $candidate
     * @return bool
     */
    protected function isNonCallableAndNonUserDefinedFunctionName(mixed $candidate): bool
    {
        $isNonStringScalar = is_scalar($candidate) && !is_string($candidate);

        $isNonCallableStringOrArray = (is_string($candidate) || is_array($candidate)) && !is_callable($candidate);

        return $isNonStringScalar || $isNonCallableStringOrArray || $this->isNonUserDefinedFunctionName($candidate);
    }

    /**
     * @param mixed $candidate
     * @return bool
     */
    protected function isNonUserDefinedFunctionName(mixed $candidate): bool
    {
        try {
            $isNonUserDefinedFunctionName = (
                is_string($candidate)
                && is_callable($candidate)
                && !(new \ReflectionFunction($candidate))->isUserDefined()
            );
        } catch (\ReflectionException) {
            $isNonUserDefinedFunctionName = false;
        }
        return $isNonUserDefinedFunctionName;
    }
}
