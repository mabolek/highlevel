<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads Configuration/Highlevel.yaml files and lets each integration create services from its own part of them.
 *
 * Runs after attributes have been read and before the compiler passes of the integrations.
 */
final class YamlPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.yaml_object';

    /** @var array<string, Integration> */
    private readonly array $integrations;

    /**
     * @param array<string, string> $files Extension key => path of the YAML file
     * @param list<Integration> $integrations
     */
    public function __construct(
        private readonly array $files,
        array $integrations,
    ) {
        $integrationsByKey = [];

        foreach ($integrations as $integration) {
            $integrationsByKey += array_fill_keys(array_keys($integration->getYamlKeys()), $integration);
        }

        $this->integrations = $integrationsByKey;
    }

    public function process(ContainerBuilder $container): void
    {
        $converter = new ValueConverter($this->collectClasses($container));

        foreach ($this->files as $extensionKey => $file) {
            foreach (Yaml::parseFile($file, Yaml::PARSE_CUSTOM_TAGS) ?? [] as $yamlKey => $entries) {
                $integration = $this->integrations[$yamlKey] ?? throw new \LogicException(
                    'Unknown key "' . $yamlKey . '" in ' . $file . '. Available: '
                    . implode(', ', array_keys($this->integrations)) . '.',
                    1767267872
                );

                foreach ($entries ?? [] as $name => $arguments) {
                    $container->addDefinitions(
                        $this->explainErrors(
                            $integration->getYamlKeys()[$yamlKey] . ' "' . $name . '" in ' . $file,
                            static fn(): array => $integration->createFromYaml(
                                $yamlKey,
                                $extensionKey,
                                $name,
                                $arguments,
                                $converter
                            )
                        )
                    );
                }
            }
        }
    }

    /**
     * Adds the place in the YAML file to the message of an exception.
     *
     * @template T
     * @param \Closure(): T $create
     * @return T
     * @throws \LogicException
     */
    private function explainErrors(string $place, \Closure $create): mixed
    {
        try {
            return $create();
        } catch (\Error | \InvalidArgumentException $exception) {
            throw new \LogicException(
                'Invalid ' . $place . ': ' . $exception->getMessage(),
                1767267812,
                $exception
            );
        }
    }

    /**
     * @return array<string, class-string> #[YamlObject] name => class
     * @throws \LogicException
     */
    private function collectClasses(ContainerBuilder $container): array
    {
        $classes = [];

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $name = $tags[0]['object'];

            if (isset($classes[$name])) {
                throw new \LogicException(
                    sprintf('Both %s and %s use #[YamlObject(\'%s\')].', $classes[$name], $class, $name),
                    1767267822
                );
            }

            if (!is_subclass_of($class, ValueProvider::class)) {
                InvokableSignature::parameters($class, InvokableSignature::VALUE, ['string', 'array']);
            }

            $classes[$name] = $class;
        }

        ksort($classes);

        return $classes;
    }
}
