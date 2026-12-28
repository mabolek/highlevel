<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Symfony\Component\DependencyInjection\Definition;

final class DefinitionFactory
{
    /**
     * @param class-string $class
     * @param array<string, mixed> $arguments Constructor arguments by name. All others are autowired.
     */
    public static function create(string $class, array $arguments = []): Definition
    {
        $definition = (new Definition($class))->setAutowired(true);

        foreach ($arguments as $argument => $value) {
            $definition->setArgument('$' . $argument, $value);
        }

        return $definition;
    }
}
