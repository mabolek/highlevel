<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Context\Context;
use TYPO3\CMS\Core\Resource\File;

/**
 * Reads and validates what the __invoke() method of an integration class asks for and returns.
 */
final class InvokableSignature
{
    /** What values in #[YamlObject] can ask for. Which contexts exist depends on the integration. */
    public const VALUE = ['string', File::class, Context::class];

    /**
     * @param list<string> $allowedParameters Context::class stands for all contexts
     * @param list<string> $allowedReturnTypes
     * @return list<string> The parameter types
     * @throws \LogicException
     */
    public static function parameters(string $class, array $allowedParameters, array $allowedReturnTypes): array
    {
        if (!method_exists($class, '__invoke')) {
            throw new \LogicException($class . ' has no __invoke() method.', 1767267802);
        }

        $method = new \ReflectionMethod($class, '__invoke');

        if (!in_array((string)$method->getReturnType(), $allowedReturnTypes, true)) {
            throw new \LogicException(
                $class . '::__invoke() must return ' . implode(' or ', $allowedReturnTypes) . '.',
                1767267803
            );
        }

        $types = [];

        foreach ($method->getParameters() as $parameter) {
            $type = (string)$parameter->getType();
            $isAnyContext = in_array(Context::class, $allowedParameters, true) && self::usesContext([$type]);

            if (!$isAnyContext && !in_array($type, $allowedParameters, true)) {
                throw new \LogicException(sprintf(
                    '%s::__invoke() parameter $%s has type "%s". Supported here: %s.',
                    $class,
                    $parameter->getName(),
                    $type,
                    implode(', ', $allowedParameters)
                ), 1767267804);
            }

            $types[] = $type;
        }

        return $types;
    }

    /**
     * @param list<string> $parameters
     */
    public static function usesContext(array $parameters): bool
    {
        return array_filter(
            $parameters,
            static fn(string $parameter): bool => is_a($parameter, Context::class, true)
        ) !== [];
    }
}
