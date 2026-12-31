<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use TYPO3\CMS\Core\Core\Environment;

/**
 * Finds Configuration/Highlevel.yaml files, and registers the classes of extensions that require mabolek/highlevel and
 * have no Services file of their own. This is what keeps an integration down to one file.
 */
final class ConsumerServices
{
    /**
     * @return array{array<string, string>, array<string, string>} YAML files by extension key, and extension keys by
     *     namespace
     */
    public static function register(ContainerConfigurator $container): array
    {
        $yamlFiles = [];
        $namespaces = [];

        foreach (self::findExtensionPaths() as $path) {
            $composerJson = self::readComposerJson($path);

            if (!isset($composerJson['require']['mabolek/highlevel'])) {
                continue;
            }

            $extensionKey = $composerJson['extra']['typo3/cms']['extension-key'];
            $directories = $composerJson['autoload']['psr-4'] ?? [];
            $namespaces += array_fill_keys(array_keys($directories), $extensionKey);

            if (file_exists($path . '/Configuration/Highlevel.yaml')) {
                $yamlFiles[$extensionKey] = $path . '/Configuration/Highlevel.yaml';
            }

            self::registerClasses($container, $path, $directories);
        }

        return [$yamlFiles, $namespaces];
    }

    /**
     * @param array<string, string> $namespaces Namespace => extension key
     * @throws \LogicException
     */
    public static function findExtensionKey(string $class, array $namespaces): string
    {
        foreach ($namespaces as $namespace => $extensionKey) {
            if (str_starts_with($class, $namespace)) {
                return $extensionKey;
            }
        }

        throw new \LogicException(
            $class . ' uses an attribute of Highlevel, but its extension does not require mabolek/highlevel in '
                . 'composer.json.',
            1767267835
        );
    }

    private static function readComposerJson(string $path): array
    {
        if (!file_exists($path . '/composer.json')) {
            return [];
        }

        return json_decode(
            (string)file_get_contents($path . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * @param array<string, string> $directories Directory by namespace
     */
    private static function registerClasses(ContainerConfigurator $container, string $path, array $directories): void
    {
        if (
            file_exists($path . '/Configuration/Services.yaml')
            || file_exists($path . '/Configuration/Services.php')
        ) {
            return;
        }

        $services = $container->services()->defaults()->autowire()->autoconfigure()->private();

        foreach ($directories as $namespace => $directory) {
            if (is_dir($path . '/' . $directory)) {
                $services->load($namespace, realpath($path . '/' . $directory) . '/*');
            }
        }
    }

    /**
     * The package manager cannot be used here, because the service container is still being built.
     *
     * @return list<string>
     */
    private static function findExtensionPaths(): array
    {
        if (Environment::isComposerMode()) {
            return array_values(array_filter(
                array_map(
                    InstalledVersions::getInstallPath(...),
                    array_unique(InstalledVersions::getInstalledPackagesByType('typo3-cms-extension'))
                ),
                static fn(?string $path): bool => $path !== null
            ));
        }

        $packageStatesFile = Environment::getPackageStatesFile();

        if (!file_exists($packageStatesFile)) {
            return [];
        }

        // Contains the active extensions only
        return array_values(array_map(
            static fn(array $package): string => Environment::getPublicPath()
                . '/' . rtrim($package['packagePath'], '/'),
            (require $packageStatesFile)['packages'] ?? []
        ));
    }
}
