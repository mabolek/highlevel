<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

use Mabolek\Highlevel\DependencyInjection\ValueConverter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * A kind of place in TYPO3 where values can be used. Everything a kind needs is in its own folder, and it is added to
 * the list in Configuration/Services.php.
 */
interface Integration
{
    /**
     * Registers the attributes for PHP classes and the compiler pass that collects the services.
     */
    public function register(ContainerBuilder $builder): void;

    /**
     * @return array<string, string> Key in Configuration/Highlevel.yaml => what to call one entry in error messages
     */
    public function getYamlKeys(): array;

    /**
     * @param string $yamlKey One of the keys from getYamlKeys()
     * @param string $name The key of the entry
     * @param array<string, mixed> $arguments What the entry contains
     * @return array<string, Definition> Services by ID, with the tag that the compiler pass looks for
     * @throws \InvalidArgumentException
     */
    public function createFromYaml(
        string $yamlKey,
        string $extensionKey,
        string $name,
        array $arguments,
        ValueConverter $converter,
    ): array;
}
