<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Value\Condition\All;
use Mabolek\Highlevel\Value\Condition\Any;
use Mabolek\Highlevel\Value\Flow\Cache;
use Mabolek\Highlevel\Value\Flow\IfElse;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Flow\SwitchCase;
use Mabolek\Highlevel\Value\Source\File;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\Request\Request;
use Mabolek\Highlevel\Value\Structure;
use Mabolek\Highlevel\Value\TransformedValue;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\ValueType;
use Mabolek\Highlevel\Value\YamlValue;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;
use TYPO3\CMS\Core\Resource\File as FileResource;

/**
 * Turns the values in YAML into service definitions: a tag names a #[YamlValue] class, the keys below it are
 * the constructor arguments. Arguments that are left out are autowired or use their default value. Inside !Steps, a
 * left-out "value" is the result of the previous step.
 */
final class ValueConverter
{
    /** The type of a value that never has a result, because it stops */
    private const STOPS = ['never'];

    private const TRANSLATABLE = 'Translatable';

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

        return $this->convertToDefinition($value, $scope, null);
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

    /**
     * For places that need an object. The result of "!Translatable" can also be an array.
     */
    private function convertToDefinition(TaggedValue $value, ValueScope $scope, ?StepPosition $position): Definition
    {
        $result = $this->convertAny($value, $scope, $position);

        return $result instanceof Definition
            ? $result
            : DefinitionFactory::create(Structure::class, ['content' => $result]);
    }

    private function convertAny(mixed $value, ValueScope $scope, ?StepPosition $position): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->convertAny($item, $scope, $position), $value);
        }

        if (!$value instanceof TaggedValue) {
            return $value;
        }

        // A structure stays an array with labels inside, so it has no class of its own.
        return $value->getTag() === self::TRANSLATABLE
            ? $this->convertTranslatable($value->getValue(), $scope, $position)
            : $this->convertTag($value, $scope, $position);
    }

    private function convertTag(TaggedValue $value, ValueScope $scope, ?StepPosition $position): Definition
    {
        $name = $value->getTag();
        $class = $this->findClass($name);
        $this->checkAvailability($name, $class, $value->getValue(), $scope, $position);

        return match (true) {
            $class === Steps::class => $this->convertSteps($value->getValue(), $scope, $position),
            $class === Cache::class => $this->convertCache($this->getArguments($value), $scope, $position),
            $class === IfElse::class => $this->convertIf($this->getArguments($value), $scope, $position),
            $class === SwitchCase::class => $this->convertSwitch($this->getArguments($value), $scope, $position),
            in_array($class, [All::class, Any::class], true) => $this->convertConditions(
                $name,
                $class,
                $value->getValue(),
                $scope,
                $position
            ),
            is_subclass_of($class, ValueTransformer::class) => $this->convertTransformer(
                $name,
                $class,
                $value,
                $scope,
                $position
            ),
            is_subclass_of($class, Request::class) => $this->convertRequest(
                $name,
                $class,
                $this->getArguments($value),
                $scope,
                $position
            ),
            default => $this->convertObject($name, $class, $this->getArguments($value), $scope, $position),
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
        ?StepPosition $position,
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

        if ($class === Previous::class && $position === null) {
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

    /**
     * @throws \InvalidArgumentException
     */
    private function convertIf(array $arguments, ValueScope $scope, ?StepPosition $position): Definition
    {
        $branches = $arguments['elseIf'] ?? [];

        foreach (is_array($branches) && array_is_list($branches) ? $branches : [null] as $branch) {
            if (!is_array($branch) || count($branch) !== 2 || !isset($branch['condition'], $branch['then'])) {
                throw new \InvalidArgumentException(
                    '"elseIf" of "!If" needs a list. Each item has a "condition" and "then".',
                    1767267948
                );
            }
        }

        return $this->convertObject(
            'If',
            IfElse::class,
            $this->addLastBranch('If', 'else', $arguments, $position),
            $scope,
            $position
        );
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function convertSwitch(array $arguments, ValueScope $scope, ?StepPosition $position): Definition
    {
        if (!is_array($arguments['cases'] ?? null) || $arguments['cases'] === []) {
            throw new \InvalidArgumentException('"!Switch" needs "cases", such as "de: !Trim".', 1767267949);
        }

        if ($position !== null) {
            $arguments['value'] ??= new TaggedValue('Previous', '');
        }

        $definition = $this->convertObject(
            'Switch',
            SwitchCase::class,
            $this->addLastBranch('Switch', 'default', $arguments, $position),
            $scope,
            $position
        );

        $types = $this->getTypes($definition->getArgument('$value'), $position);

        if (!ValueType::canMatch($types, ['string'])) {
            throw new \InvalidArgumentException(
                '"!Switch" needs text, but gets ' . ValueType::describe($types) . '.',
                1767267950
            );
        }

        return $definition;
    }

    /**
     * Without "else" or "default", steps go on with the result they have. Anywhere else, there is none.
     *
     * @throws \InvalidArgumentException
     */
    private function addLastBranch(string $name, string $branch, array $arguments, ?StepPosition $position): array
    {
        if (array_key_exists($branch, $arguments)) {
            return $arguments;
        }

        if ($position === null) {
            throw new \InvalidArgumentException(sprintf(
                '"!%s" needs "%s", because it is not in "!Steps". To do nothing, use "%s: !StopQuietly".',
                $name,
                $branch,
                $branch
            ), 1767267951);
        }

        return [...$arguments, $branch => new TaggedValue('Previous', '')];
    }

    /**
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function convertConditions(
        string $name,
        string $class,
        mixed $conditions,
        ValueScope $scope,
        ?StepPosition $position,
    ): Definition {
        if (!is_array($conditions) || $conditions === [] || !array_is_list($conditions)) {
            throw new \InvalidArgumentException('"!' . $name . '" needs a list of conditions.', 1767267952);
        }

        return DefinitionFactory::create($class, [
            'conditions' => $this->convertAny($conditions, $scope, $position),
        ]);
    }

    private function convertCache(array $arguments, ValueScope $scope, ?StepPosition $position): Definition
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

        $value = $arguments['value'] instanceof TaggedValue
            ? $this->convertToDefinition($arguments['value'], $scope, $position)
            : $arguments['value'];
        unset($arguments['value']);

        return $this->createCache($value, $arguments);
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function createCache(mixed $value, array $options): Definition
    {
        if ($this->getTypes($value, null) === [FileResource::class]) {
            throw new \InvalidArgumentException('"!Cache" cannot remember a file, only its content.', 1767267942);
        }

        return $this->cacheFactory->create($value, $options);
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
        ?StepPosition $position,
    ): Definition {
        if (isset($arguments['data']) && !isset($arguments['method'])) {
            throw new \InvalidArgumentException(
                '"!' . $name . '" with "data" also needs a "method", such as POST. '
                . 'The default is GET, which sends no data.',
                1767267871
            );
        }

        $cache = $arguments['cache'] ?? null;
        unset($arguments['cache']);
        $request = $this->convertObject($name, $class, $arguments, $scope, $position);

        if ($cache === null) {
            return $request;
        }

        if (!is_array($cache)) {
            throw new \InvalidArgumentException(
                '"cache" needs a "lifetime" and optionally "stale". Leave it out to not cache the request.',
                1767267855
            );
        }

        return $this->createCache($request, $cache);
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
        ?StepPosition $position,
    ): Definition {
        $this->checkArguments($name, $class, $arguments);
        $arguments = $this->convertLabels($name, $class, $arguments);

        return DefinitionFactory::create(
            $class,
            $this->convertAny($this->convertOptions($name, $class, $arguments), $scope, $position)
        );
    }

    /**
     * Arguments with the type "string|ValueProvider" are always a text, so a label needs no tag there. Anything else
     * can be data, which stays as it is. Names, paths, and patterns are the same in every language.
     *
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function convertLabels(string $name, string $class, array $arguments): array
    {
        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $argument = $parameter->getName();
            $value = $arguments[$argument] ?? null;
            $isTagged = $value instanceof TaggedValue && $value->getTag() === self::TRANSLATABLE;
            $types = ValueType::fromReflection($parameter->getType(), false);

            if ((!$isTagged && !Label::isLabel($value)) || in_array('mixed', $types, true)) {
                continue;
            }

            if (array_diff(['string', ValueProvider::class], $types) !== []) {
                throw new \InvalidArgumentException(
                    '"' . $argument . '" of "!' . $name . '" cannot be a label.',
                    1767267964
                );
            }

            $arguments[$argument] = $isTagged ? $value : new TaggedValue(self::TRANSLATABLE, $value);
        }

        return $arguments;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function convertTranslatable(mixed $value, ValueScope $scope, ?StepPosition $position): mixed
    {
        if (Label::isLabel($value)) {
            return DefinitionFactory::create(Label::class, ['label' => $value]);
        }

        $tagged = $this->tagLabels($value);

        if (!is_array($value) || !$this->contains($tagged, [self::TRANSLATABLE], false)) {
            throw new \InvalidArgumentException(
                '"!Translatable" needs a text that starts with "LLL:", or a list or an object with such texts.',
                1767267965
            );
        }

        return $this->convertAny($tagged, $scope, $position);
    }

    /**
     * Finds all labels in a structure, also in the arguments of other values.
     */
    private function tagLabels(mixed $value): mixed
    {
        return match (true) {
            Label::isLabel($value) => new TaggedValue(self::TRANSLATABLE, $value),
            is_array($value) => array_map($this->tagLabels(...), $value),
            $value instanceof TaggedValue && $value->getTag() !== self::TRANSLATABLE => new TaggedValue(
                $value->getTag(),
                $this->tagLabels($value->getValue())
            ),
            default => $value,
        };
    }

    /**
     * @param class-string<ValueTransformer> $class
     * @throws \InvalidArgumentException
     */
    private function convertTransformer(
        string $name,
        string $class,
        TaggedValue $tag,
        ValueScope $scope,
        ?StepPosition $position,
    ): Definition {
        $signature = TransformerSignature::fromClass($class);

        if (!in_array($signature->context, ['', Context::class, ...$scope->parameters], true)) {
            throw new \InvalidArgumentException('"!' . $name . '" cannot be used here.', 1767267837);
        }

        if ($this->usesAllKeys($class)) {
            $arguments = [];
            $value = $tag->getValue();
        } else {
            $arguments = $this->getArguments($tag);
            $value = $arguments['value'] ?? null;
            unset($arguments['value']);
        }

        // A tag without anything below it has an empty string as its value.
        if ($value === null || ($arguments === [] && $value === '' && $tag->getValue() === '')) {
            $value = $this->getDefaultValue($name, $signature, $scope, $position);
        }

        $value = $this->convertAny($value, $scope, $position);
        $this->checkType($name, $signature, $value, $position);

        return DefinitionFactory::create(TransformedValue::class, [
            'transformer' => $this->convertObject($name, $class, $arguments, $scope, $position),
            'value' => $value,
            'types' => $signature->input,
        ]);
    }

    /**
     * @param class-string<ValueTransformer> $class
     */
    private function usesAllKeys(string $class): bool
    {
        $attribute = (new \ReflectionClass($class))->getAttributes(YamlValue::class)[0] ?? null;

        return $attribute?->newInstance()->usesAllKeys ?? false;
    }

    /**
     * A transformer for files starts with the file of the record, so that nobody has to write "!File". In steps, all
     * others start with the previous result.
     *
     * @throws \InvalidArgumentException
     */
    private function getDefaultValue(
        string $name,
        TransformerSignature $signature,
        ValueScope $scope,
        ?StepPosition $position,
    ): TaggedValue {
        $isFirst = $position === null || $position->isFirst;

        if ($isFirst && in_array(FileResource::class, $signature->input, true)) {
            if (!in_array(File::class, $scope->unavailable, true)) {
                return new TaggedValue('File', '');
            }

            if ($signature->input === [FileResource::class]) {
                throw new \InvalidArgumentException('"!' . $name . '" cannot be used here.', 1767267837);
            }
        }

        return $position === null
            ? throw new \InvalidArgumentException('"!' . $name . '" needs a "value".', 1767267823)
            : new TaggedValue('Previous', '');
    }

    /**
     * @throws \InvalidArgumentException If it is already clear that the transformer cannot work with the value
     */
    private function checkType(
        string $name,
        TransformerSignature $signature,
        mixed $value,
        ?StepPosition $position,
    ): void {
        $types = $this->getTypes($value, $position);

        if (!ValueType::canMatch($types, $signature->input)) {
            throw new \InvalidArgumentException(
                '"!' . $name . '" needs ' . ValueType::describe($signature->input) . ', but gets '
                . ValueType::describe($types) . '.',
                1767267824
            );
        }
    }

    /**
     * @return list<string> What a converted value can be, see ValueType
     */
    private function getTypes(mixed $value, ?StepPosition $position): array
    {
        if (!$value instanceof Definition) {
            return [is_array($value) ? 'array' : 'string'];
        }

        $arguments = $value->getArguments();
        $class = (string)$value->getClass();

        return match ($class) {
            Previous::class => $position->previousTypes ?? ['mixed'],
            TransformedValue::class => TransformerSignature::fromClass($arguments['$transformer']->getClass())->output,
            Steps::class => $this->getTypesOfSteps($arguments['$steps'], $position),
            Cache::class => $this->getTypes($arguments['$value'], $position),
            IfElse::class, SwitchCase::class => $this->getTypesOfBranches($value, $position),
            default => ValueType::fromReflection((new \ReflectionMethod($class, 'resolve'))->getReturnType(), true),
        };
    }

    /**
     * @param non-empty-list<Definition> $steps
     * @return list<string>
     */
    private function getTypesOfSteps(array $steps, ?StepPosition $position): array
    {
        foreach ($steps as $step) {
            $position = new StepPosition(false, $this->getTypes($step, $position));
        }

        return $position->previousTypes;
    }

    /**
     * @return list<string>
     */
    private function getTypesOfBranches(Definition $value, ?StepPosition $position): array
    {
        $types = array_merge(...array_map(
            fn(mixed $branch): array => $this->getTypes($branch, $position),
            $this->getBranches($value)
        ));

        // Branches that stop have no result.
        $types = array_values(array_unique(array_diff($types, self::STOPS)));

        return $types === [] ? self::STOPS : $types;
    }

    /**
     * @param Definition $value Of IfElse or SwitchCase
     * @return non-empty-list<mixed> Everything that can become the result
     */
    private function getBranches(Definition $value): array
    {
        $arguments = $value->getArguments();

        return $value->getClass() === IfElse::class
            ? [$arguments['$then'], ...array_column($arguments['$elseIf'] ?? [], 'then'), $arguments['$else']]
            : [...array_values($arguments['$cases']), $arguments['$default']];
    }

    /**
     * Whether a value only decides if the steps go on, and has no result of its own.
     */
    private function isOnlyCheck(mixed $value): bool
    {
        if (!$value instanceof Definition || !in_array($value->getClass(), [IfElse::class, SwitchCase::class], true)) {
            return false;
        }

        foreach ($this->getBranches($value) as $branch) {
            $goesOn = $branch instanceof Definition && $branch->getClass() === Previous::class;

            if (!$goesOn && $this->getTypes($branch, null) !== self::STOPS && !$this->isOnlyCheck($branch)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Services are added automatically, and so is everything with an attribute. The rest has to be in YAML, and nothing
     * else.
     *
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function checkArguments(string $name, string $class, array $arguments): void
    {
        $available = [];

        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            $isService = $type instanceof \ReflectionNamedType && !$type->isBuiltin() && !enum_exists($type->getName());

            if ($isService && !is_a($type->getName(), ValueProvider::class, true)) {
                continue;
            }

            $available[] = $parameter->getName();

            if (
                !$parameter->isOptional()
                && $parameter->getAttributes() === []
                && !array_key_exists($parameter->getName(), $arguments)
            ) {
                throw new \InvalidArgumentException(
                    '"!' . $name . '" needs "' . $parameter->getName() . '".',
                    1767267891
                );
            }
        }

        $unknown = array_diff(array_keys($arguments), $available);

        if ($unknown !== []) {
            throw new \InvalidArgumentException(
                '"!' . $name . '" has no "' . implode('", "', $unknown) . '". Available: '
                . ($available === [] ? 'nothing' : implode(', ', $available)) . '.',
                1767267941
            );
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

    private function convertSteps(mixed $steps, ValueScope $scope, ?StepPosition $position): Definition
    {
        if (!is_array($steps) || $steps === [] || !array_is_list($steps)) {
            throw new \InvalidArgumentException('"!Steps" needs a list of values.', 1767267816);
        }

        $definitions = [];
        $stepWithResult = 0;

        // The first step gets what the steps around it have, or the text in the field.
        $position ??= new StepPosition(true, ['string']);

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
                $definitions = [$this->createCache($previousSteps, (array)$step->getValue())];

                continue;
            }

            $definition = $this->convertToDefinition($step, $scope, $position);
            $types = $this->getTypes($definition, $position);

            if ($types === self::STOPS && $index < count($steps) - 1) {
                throw new \InvalidArgumentException(sprintf(
                    'Step %d (!%s) always stops, so the steps after it are never used.',
                    $index + 1,
                    $step->getTag()
                ), 1767267953);
            }

            if ($stepWithResult > 0 && $types !== self::STOPS && !$this->usesPrevious($definition)) {
                throw new \InvalidArgumentException(sprintf(
                    'Step %d (!%s) does not use the result of step %d. Add "!Previous" where it belongs.',
                    $index + 1,
                    $step->getTag(),
                    $stepWithResult
                ), 1767267818);
            }

            $definitions[] = $definition;

            // After a check, everything is as it was before. The next step can still be the first one with a result.
            if (!$this->isOnlyCheck($definition)) {
                $position = new StepPosition(false, $types);
                $stepWithResult = $index + 1;
            }
        }

        return DefinitionFactory::create(Steps::class, ['steps' => $definitions]);
    }

    private function usesPrevious(mixed $value): bool
    {
        if ($value instanceof Definition) {
            $arguments = $value->getArguments();

            if ($value->getClass() === Previous::class) {
                return true;
            }

            // In nested steps, only the first step can see the result from outside.
            $value = $value->getClass() === Steps::class ? [$arguments['$steps'][0]] : $arguments;
        }

        return is_array($value) && array_filter($value, $this->usesPrevious(...)) !== [];
    }
}
