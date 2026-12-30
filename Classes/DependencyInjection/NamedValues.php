<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Value\Transform\StdWrap;
use Mabolek\Highlevel\Value\YamlValue;
use Symfony\Component\Yaml\Tag\TaggedValue;

/**
 * The entries below "values" in YAML: a name for a value with some or all of its arguments.
 *
 * Wherever a name is used as a tag, it is replaced with the value behind it before anything else happens. Integrations
 * and ValueConverter therefore never see the names.
 */
final class NamedValues
{
    /** @var array<string, TaggedValue> */
    private array $values = [];

    /** @var array<string, string> Name => class or file that defines it */
    private array $origins;

    /**
     * @param array<string, class-string> $classes #[YamlValue] name => class
     */
    public function __construct(array $classes)
    {
        $this->origins = $classes;
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function add(string $name, mixed $value, string $file): void
    {
        new YamlValue($name);

        if (isset($this->origins[$name])) {
            throw new \InvalidArgumentException(
                'The name is already used in ' . $this->origins[$name] . '.',
                1767267873
            );
        }

        if (!$value instanceof TaggedValue) {
            throw new \InvalidArgumentException('It must be a tag such as "!RestRequest".', 1767267874);
        }

        $this->values[$name] = $value;
        $this->origins[$name] = $file;
    }

    /**
     * Replaces all names, also inside other values.
     *
     * @throws \InvalidArgumentException
     */
    public function expand(mixed $value): mixed
    {
        return $this->expandAny($value, []);
    }

    /**
     * Looks for mistakes in a named value, even if it is not used anywhere.
     *
     * @throws \InvalidArgumentException
     */
    public function validate(string $name): void
    {
        $this->checkNames($this->expandAny($this->values[$name], [$name]));
    }

    private function checkNames(mixed $value): void
    {
        if ($value instanceof TaggedValue) {
            if (!isset($this->origins[$value->getTag()])) {
                throw new \InvalidArgumentException(
                    'Unknown value "!' . $value->getTag() . '". Available: !'
                    . implode(', !', array_keys($this->origins)) . '.',
                    1767267813
                );
            }

            $value = $value->getValue();
        }

        if (is_array($value)) {
            array_walk($value, $this->checkNames(...));
        }
    }

    /**
     * @param list<string> $path Names that are being replaced right now
     * @throws \InvalidArgumentException
     */
    private function expandAny(mixed $value, array $path): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->expandAny($item, $path), $value);
        }

        if (!$value instanceof TaggedValue) {
            return $value;
        }

        $name = $value->getTag();
        $arguments = $this->expandAny($value->getValue(), $path);

        if (!isset($this->values[$name])) {
            return new TaggedValue($name, $arguments);
        }

        if (in_array($name, $path, true)) {
            throw new \InvalidArgumentException(
                'The values use each other in a circle: !' . implode(' → !', [...$path, $name]) . '.',
                1767267875
            );
        }

        return $this->addArguments($name, $this->expandAny($this->values[$name], [...$path, $name]), $arguments);
    }

    private function addArguments(string $name, TaggedValue $value, mixed $arguments): TaggedValue
    {
        // A tag without arguments has an empty string as its value.
        if (in_array($arguments, ['', null, []], true)) {
            return $value;
        }

        if ($value->getTag() === 'Steps') {
            throw new \InvalidArgumentException(
                '"!' . $name . '" stands for "!Steps" and therefore takes no arguments.',
                1767267876
            );
        }

        if (!$this->isMap($arguments)) {
            throw new \InvalidArgumentException('"!' . $name . '" needs named arguments.', 1767267814);
        }

        $presets = $value->getValue();
        $arguments = $this->isMap($presets) ? $this->merge($presets, $arguments) : $arguments;

        // Nobody can see the order of the merged functions, so it must not matter.
        return new TaggedValue(
            $value->getTag(),
            $value->getTag() === 'StdWrap' ? StdWrap::sort($arguments) : $arguments
        );
    }

    private function merge(array $presets, array $arguments): array
    {
        foreach ($arguments as $key => $argument) {
            $presets[$key] = $this->isMap($argument) && $this->isMap($presets[$key] ?? null)
                ? $this->merge($presets[$key], $argument)
                : $argument;
        }

        return $presets;
    }

    private function isMap(mixed $value): bool
    {
        return is_array($value) && !array_is_list($value);
    }
}
