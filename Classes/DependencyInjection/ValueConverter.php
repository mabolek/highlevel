<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Flow\Cache;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\Request;
use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;

/**
 * Turns the values in YAML into service definitions: a tag names a #[YamlValue] class, the keys below it are
 * the constructor arguments. Arguments that are left out are autowired or use their default value. Inside !Steps, a
 * left-out "value" is the result of the previous step.
 */
final class ValueConverter
{
    private readonly CacheDefinitionFactory $cacheFactory;

    /**
     * @param array<string, class-string> $classes #[YamlValue] name => class
     */
    public function __construct(
        private readonly array $classes,
    ) {
        $this->cacheFactory = new CacheDefinitionFactory();
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function convert(mixed $value, ValueScope $scope): Definition
    {
        if (!$value instanceof TaggedValue) {
            throw new \InvalidArgumentException(
                '"value" must be a class name or a tag such as "!JsonRequest".',
                1767267836
            );
        }

        return $this->convertAny($value, $scope, false);
    }

    /**
     * Whether one of the names is used anywhere in the value.
     *
     * @param list<string> $names
     * @param bool $orUnknown Also true for values of other extensions, which can read the page number themselves
     */
    public function contains(mixed $value, array $names, bool $orUnknown): bool
    {
        if ($value instanceof TaggedValue) {
            $class = $this->classes[$value->getTag()] ?? null;
            $isUnknown = $orUnknown && $class !== null && !str_starts_with($class, 'Mabolek\\Highlevel\\Value\\');

            return $isUnknown
                || in_array($value->getTag(), $names, true)
                || $this->contains($value->getValue(), $names, $orUnknown);
        }

        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if ($this->contains($item, $names, $orUnknown)) {
                return true;
            }
        }

        return false;
    }

    private function convertAny(mixed $value, ValueScope $scope, bool $inSteps): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->convertAny($item, $scope, $inSteps), $value);
        }

        if (!$value instanceof TaggedValue) {
            return $value;
        }

        $name = $value->getTag();
        $class = $this->findClass($name);
        $this->checkAvailability($name, $class, $value->getValue(), $scope, $inSteps);

        return match (true) {
            $class === Steps::class => $this->convertSteps($value->getValue(), $scope),
            $class === Cache::class => $this->convertCache($this->getArguments($value), $scope, $inSteps),
            is_subclass_of($class, Request::class) => $this->convertRequest(
                $name,
                $class,
                $this->getArguments($value),
                $scope,
                $inSteps
            ),
            default => $this->convertObject($name, $class, $this->getArguments($value), $scope, $inSteps),
        };
    }

    /**
     * @return class-string
     * @throws \InvalidArgumentException
     */
    private function findClass(string $name): string
    {
        return $this->classes[$name] ?? throw new \InvalidArgumentException(
            'Unknown value "!' . $name . '". Available: !' . implode(', !', array_keys($this->classes)) . '.',
            1767267813
        );
    }

    private function checkAvailability(
        string $name,
        string $class,
        mixed $arguments,
        ValueScope $scope,
        bool $inSteps,
    ): void {
        if (in_array($class, $scope->unavailable, true)) {
            throw new \InvalidArgumentException('"!' . $name . '" cannot be used here.', 1767267837);
        }

        if ($class === Input::class && !in_array($arguments['name'] ?? null, $scope->inputFields, true)) {
            throw new \InvalidArgumentException(
                $scope->inputFields === []
                    ? '"!Input" cannot be used here without "fields".'
                    : '"!Input" needs the "name" of a field. Available: ' . implode(', ', $scope->inputFields) . '.',
                1767267838
            );
        }

        if ($class === Previous::class && !$inSteps) {
            throw new \InvalidArgumentException('"!Previous" can only be used inside "!Steps".', 1767267815);
        }
    }

    /**
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    private function getArguments(TaggedValue $value): array
    {
        $arguments = $value->getValue();

        // A tag without arguments, such as "!FileContent", has an empty string as its value.
        if (in_array($arguments, ['', null, []], true)) {
            return [];
        }

        if (!is_array($arguments) || array_is_list($arguments)) {
            throw new \InvalidArgumentException('"!' . $value->getTag() . '" needs named arguments.', 1767267814);
        }

        return $arguments;
    }

    private function convertCache(array $arguments, ValueScope $scope, bool $inSteps): Definition
    {
        if (!isset($arguments['value'])) {
            throw new \InvalidArgumentException(
                '"!Cache" needs a "value". Only as a step of its own does it remember the steps before it.',
                1767267850
            );
        }

        if ($this->contains($arguments['value'], ['SaveFile'], false)) {
            throw new \InvalidArgumentException('"!SaveFile" cannot be inside of "!Cache".', 1767267929);
        }

        $value = $this->convertAny($arguments['value'], $scope, $inSteps);
        unset($arguments['value']);

        return $this->cacheFactory->create($value, $arguments);
    }

    /**
     * @param class-string<Request> $class
     * @throws \InvalidArgumentException
     */
    private function convertRequest(
        string $name,
        string $class,
        array $arguments,
        ValueScope $scope,
        bool $inSteps,
    ): Definition {
        $data = array_keys(array_intersect_key($arguments, ['json' => true, 'body' => true]));

        if (count($data) > 1) {
            throw new \InvalidArgumentException(
                '"!' . $name . '" can have "json" or "body", but not both.',
                1767267932
            );
        }

        if ($data !== [] && !isset($arguments['method'])) {
            throw new \InvalidArgumentException(
                '"!' . $name . '" with "' . $data[0] . '" also needs a "method", such as POST. '
                . 'The default is GET, which sends no data.',
                1767267871
            );
        }

        $cache = $arguments['cache'] ?? null;
        unset($arguments['cache']);
        $request = $this->convertObject($name, $class, $arguments, $scope, $inSteps);

        if ($cache === null) {
            return $request;
        }

        if (!is_array($cache)) {
            throw new \InvalidArgumentException(
                '"cache" needs a "lifetime" and optionally "stale". Leave it out to not cache the request.',
                1767267855
            );
        }

        return $this->cacheFactory->create($request, $cache);
    }

    /**
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function convertObject(
        string $name,
        string $class,
        array $arguments,
        ValueScope $scope,
        bool $inSteps,
    ): Definition {
        if (!isset($arguments['value']) && $this->needsValue($class)) {
            if (!$inSteps) {
                throw new \InvalidArgumentException('"!' . $name . '" needs a "value".', 1767267823);
            }

            $arguments['value'] = new TaggedValue('Previous', '');
        }

        $this->checkRequired($name, $class, $arguments);
        $arguments = $this->convertAny($this->convertOptions($name, $class, $arguments), $scope, $inSteps);

        return is_subclass_of($class, ValueProvider::class)
            ? DefinitionFactory::create($class, $arguments)
            : $this->createInvokable($name, $class, $arguments, $scope);
    }

    /**
     * Services are added automatically, and so is everything with an attribute. The rest has to be in YAML.
     *
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function checkRequired(string $name, string $class, array $arguments): void
    {
        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            $isService = $type instanceof \ReflectionNamedType && !$type->isBuiltin() && !enum_exists($type->getName());

            if (
                !$isService
                && !$parameter->isOptional()
                && $parameter->getAttributes() === []
                && !array_key_exists($parameter->getName(), $arguments)
            ) {
                throw new \InvalidArgumentException(
                    '"!' . $name . '" needs "' . $parameter->getName() . '".',
                    1767267891
                );
            }
        }
    }

    /**
     * Arguments with a fixed set of options have an enum as their type.
     *
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function convertOptions(string $name, string $class, array $arguments): array
    {
        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $enum = ltrim((string)$parameter->getType(), '?');
            $option = $parameter->getName();

            if (!is_subclass_of($enum, \BackedEnum::class)) {
                continue;
            }

            if (isset($arguments[$option])) {
                $arguments[$option] = $this->findOption($name, $option, $enum, $arguments[$option]);
            } elseif ($parameter->isDefaultValueAvailable()) {
                // Set, because autowiring would otherwise try to create an object of the enum.
                $arguments[$option] = $parameter->getDefaultValue();
            }
        }

        return $arguments;
    }

    /**
     * @param class-string<\BackedEnum> $enum
     * @throws \InvalidArgumentException
     */
    private function findOption(string $name, string $option, string $enum, mixed $value): \BackedEnum
    {
        $cases = array_column($enum::cases(), null, 'value');

        return (is_string($value) ? $cases[$value] ?? null : null) ?? throw new \InvalidArgumentException(
            '"' . $option . '" of "!' . $name . '" must be one of: ' . implode(', ', array_keys($cases)) . '.',
            1767267890
        );
    }

    private function createInvokable(string $name, string $class, array $arguments, ValueScope $scope): Definition
    {
        $parameters = InvokableSignature::parameters($class, InvokableSignature::VALUE, ['string', 'array']);
        $value = [];

        if (array_diff($parameters, [...$scope->parameters, Context::class]) !== []) {
            throw new \InvalidArgumentException('"!' . $name . '" cannot be used here.', 1767267837);
        }

        if (isset($arguments['value'])) {
            if (!in_array('string', $parameters, true)) {
                throw new \InvalidArgumentException('"!' . $name . '" does not take a "value".', 1767267824);
            }

            $value = ['value' => $arguments['value']];
            unset($arguments['value']);
        }

        return DefinitionFactory::create(InvokableValue::class, [
            'object' => DefinitionFactory::create($class, $arguments),
            'parameters' => $parameters,
            ...$value,
        ]);
    }

    private function needsValue(string $class): bool
    {
        if (!is_subclass_of($class, ValueProvider::class)) {
            $parameters = InvokableSignature::parameters($class, InvokableSignature::VALUE, ['string', 'array']);

            return in_array('string', $parameters, true);
        }

        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->getName() === 'value') {
                return !$parameter->isOptional();
            }
        }

        return false;
    }

    private function convertSteps(mixed $steps, ValueScope $scope): Definition
    {
        if (!is_array($steps) || $steps === [] || !array_is_list($steps)) {
            throw new \InvalidArgumentException('"!Steps" needs a list of values.', 1767267816);
        }

        $definitions = [];

        foreach ($steps as $index => $step) {
            if (!$step instanceof TaggedValue) {
                throw new \InvalidArgumentException(
                    'Step ' . ($index + 1) . ' is not a tag such as "!Trim".',
                    1767267817
                );
            }

            // A cache of its own takes the place of all steps before it. If it has a result, they are never run.
            if ($step->getTag() === 'Cache' && !isset($step->getValue()['value'])) {
                if ($index === 0) {
                    throw new \InvalidArgumentException(
                        'Step 1 (!Cache) has no steps before it to remember.',
                        1767267851
                    );
                }

                $previousSteps = DefinitionFactory::create(Steps::class, ['steps' => $definitions]);
                $definitions = [$this->cacheFactory->create($previousSteps, (array)$step->getValue())];

                continue;
            }

            $definition = $this->convertAny($step, $scope, true);

            if ($index > 0 && !$this->usesPrevious($definition)) {
                throw new \InvalidArgumentException(sprintf(
                    'Step %d (!%s) does not use the result of step %d. Add "!Previous" where it belongs.',
                    $index + 1,
                    $step->getTag(),
                    $index
                ), 1767267818);
            }

            $definitions[] = $definition;
        }

        return DefinitionFactory::create(Steps::class, ['steps' => $definitions]);
    }

    private function usesPrevious(mixed $value): bool
    {
        if ($value instanceof Definition) {
            $arguments = $value->getArguments();

            if (
                $value->getClass() === Previous::class
                // The class can read the previous result from the context, so give it the benefit of the doubt.
                || InvokableSignature::usesContext($arguments['$parameters'] ?? [])
            ) {
                return true;
            }

            // In nested steps, only the first step can see the result from outside.
            $value = $value->getClass() === Steps::class ? [$arguments['$steps'][0]] : $arguments;
        }

        return is_array($value) && array_filter($value, $this->usesPrevious(...)) !== [];
    }
}
