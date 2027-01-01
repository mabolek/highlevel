<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueTransformer;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads Configuration/Highlevel.yaml files and lets each integration create services from its own entries. The
 * "values" in all files are available everywhere.
 *
 * Runs after attributes have been read and before the compiler passes of the integrations.
 */
final class YamlPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.yaml_value';

    private const NAMED_VALUES = 'values';
    private const INTEGRATIONS = 'integrations';

    /** @var array<string, Integration> By the name of the tag */
    private readonly array $integrations;

    /**
     * @param array<string, string> $files Extension key => path of the YAML file
     * @param list<Integration> $integrations
     */
    public function __construct(
        private readonly array $files,
        array $integrations,
    ) {
        $integrationsByTag = [];

        foreach ($integrations as $integration) {
            $integrationsByTag += array_fill_keys($integration->getYamlTags(), $integration);
        }

        $this->integrations = $integrationsByTag;
    }

    public function process(ContainerBuilder $container): void
    {
        $classes = $this->collectClasses($container);
        $contents = array_map($this->readFile(...), $this->files);
        $namedValues = $this->collectNamedValues($contents, $classes);
        $converter = new ValueConverter($classes);

        foreach ($contents as $extensionKey => $content) {
            foreach ($content[self::INTEGRATIONS] ?? [] as $name => $entry) {
                $container->addDefinitions(
                    $this->explainErrors(
                        'integration "' . $name . '" in ' . $this->files[$extensionKey],
                        fn(): array => $this->createIntegration(
                            $extensionKey,
                            (string)$name,
                            $entry,
                            $namedValues,
                            $converter
                        )
                    )
                );
            }
        }
    }

    /**
     * @throws \LogicException
     */
    private function readFile(string $file): array
    {
        $content = Yaml::parseFile($file, Yaml::PARSE_CUSTOM_TAGS) ?? [];
        $unknown = array_diff(array_keys($content), [self::NAMED_VALUES, self::INTEGRATIONS]);

        if ($unknown !== []) {
            throw new \LogicException(
                'Unknown key "' . implode('", "', $unknown) . '" in ' . $file . '. Available: '
                . self::NAMED_VALUES . ', ' . self::INTEGRATIONS . '.',
                1767267872
            );
        }

        return $content;
    }

    /**
     * @return array<string, Definition>
     * @throws \InvalidArgumentException
     */
    private function createIntegration(
        string $extensionKey,
        string $name,
        mixed $entry,
        NamedValues $namedValues,
        ValueConverter $converter,
    ): array {
        if (!$entry instanceof TaggedValue) {
            throw new \InvalidArgumentException(
                'It must be a tag. ' . $this->describeAvailable(),
                1767267884
            );
        }

        $tag = $entry->getTag();
        $arguments = $entry->getValue();

        if (!isset($this->integrations[$tag])) {
            throw new \InvalidArgumentException(
                '"!' . $tag . '" is not an integration. ' . $this->describeAvailable(),
                1767267885
            );
        }

        if (!is_array($arguments) || array_is_list($arguments)) {
            throw new \InvalidArgumentException('"!' . $tag . '" needs named arguments.', 1767267886);
        }

        return $this->integrations[$tag]->createFromYaml(
            $tag,
            $extensionKey,
            $name,
            $namedValues->expand($arguments),
            $converter
        );
    }

    private function describeAvailable(): string
    {
        return 'Available: !' . implode(', !', array_keys($this->integrations)) . '.';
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

            if (is_subclass_of($class, ValueTransformer::class)) {
                TransformerSignature::fromClass($class);
            } elseif (!is_subclass_of($class, ValueProvider::class)) {
                throw new \LogicException(
                    $class . ' uses #[YamlValue], so it must implement ValueProvider or ValueTransformer.',
                    1767267943
                );
            }

            $classes[$name] = $class;
        }

        ksort($classes);

        return $classes;
    }
}
