<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Context\FieldContext;
use TYPO3\CMS\Core\Resource\File;

/**
 * Reads and validates what the __invoke() method of an integration class asks for and returns.
 */
final class InvokableSignature
{
    public const FIELD_BUTTON = ['string', File::class, FieldContext::class];
    public const CONTENT_ELEMENT = [ElementContext::class];
    public const VALUE = ['string', File::class, FieldContext::class, ElementContext::class];

    /**
     * @param list<string> $allowedParameters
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

            if (!in_array($type, $allowedParameters, true)) {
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
}
