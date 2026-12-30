<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads Configuration/Highlevel.yaml files and lets each integration create services from its own part of them. The
 * "values" in all files are available everywhere.
 *
 * Runs after attributes have been read and before the compiler passes of the integrations.
 */
final class YamlPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.yaml_value';

    private const NAMED_VALUES = 'values';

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
        $classes = $this->collectClasses($container);
        $contents = array_map(
            static fn(string $file): array => Yaml::parseFile($file, Yaml::PARSE_CUSTOM_TAGS) ?? [],
            $this->files
        );
        $namedValues = $this->collectNamedValues($contents, $classes);
        $converter = new ValueConverter($classes);

        foreach ($contents as $extensionKey => $content) {
            $file = $this->files[$extensionKey];
            unset($content[self::NAMED_VALUES]);

            foreach ($content as $yamlKey => $entries) {
                $integration = $this->integrations[$yamlKey] ?? throw new \LogicException(
                    'Unknown key "' . $yamlKey . '" in ' . $file . '. Available: '
                    . implode(', ', [self::NAMED_VALUES, ...array_keys($this->integrations)]) . '.',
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
                                $namedValues->expand($arguments),
                                $converter
                            )
                        )
                    );
                }
            }
        }
    }

    /**
     * Reads the names in all files first, because every extension can use the names of all others.
     *
     * @param array<string, array> $contents Extension key => content of the YAML file
     * @param array<string, class-string> $classes #[YamlValue] name => class
     * @throws \LogicException
     */
    private function collectNamedValues(array $contents, array $classes): NamedValues
    {
        $namedValues = new NamedValues($classes);
        $places = [];

        foreach ($contents as $extensionKey => $content) {
            foreach ($content[self::NAMED_VALUES] ?? [] as $name => $value) {
                $file = $this->files[$extensionKey];
                $places[$name] ??= 'value "' . $name . '" in ' . $file;

                $this->explainErrors(
                    'value "' . $name . '" in ' . $file,
                    static fn() => $namedValues->add((string)$name, $value, $file)
                );
            }
        }

        foreach ($places as $name => $place) {
            $this->explainErrors($place, static fn() => $namedValues->validate((string)$name));
        }

        return $namedValues;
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
     * @return array<string, class-string> #[YamlValue] name => class
     * @throws \LogicException
     */
    private function collectClasses(ContainerBuilder $container): array
    {
        $classes = [];

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $name = $tags[0]['name'];

            if (isset($classes[$name])) {
                throw new \LogicException(
                    sprintf('Both %s and %s use #[YamlValue(\'%s\')].', $classes[$name], $class, $name),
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
