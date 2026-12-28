<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Attribute\ContentElement;
use Mabolek\Highlevel\Attribute\Detail;
use Mabolek\Highlevel\Attribute\ExtensionSetting;
use Mabolek\Highlevel\Attribute\FieldButton;
use Mabolek\Highlevel\Attribute\Pagination;
use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\Cache;
use Mabolek\Highlevel\Value\FieldValue;
use Mabolek\Highlevel\Value\FileContent;
use Mabolek\Highlevel\Value\Input;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\ItemId;
use Mabolek\Highlevel\Value\ItemsPerPage;
use Mabolek\Highlevel\Value\PageNumber;
use Mabolek\Highlevel\Value\PageOffset;
use Mabolek\Highlevel\Value\Previous;
use Mabolek\Highlevel\Value\RestRequest;
use Mabolek\Highlevel\Value\StdWrap;
use Mabolek\Highlevel\Value\Steps;
use Mabolek\Highlevel\Value\ValueAction;
use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Resource\File;

/**
 * Turns Configuration/Highlevel.yaml files into service definitions: a tag names a #[YamlObject] class, the keys below
 * it are the constructor arguments. Arguments that are left out are autowired or use their default value. Inside
 * !Steps, a left-out "value" is the result of the previous step.
 *
 * Runs after attributes have been read and before FieldButtonPass.
 */
final class YamlPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.yaml_object';

    private const PAGINATION = [PageNumber::class, PageOffset::class, ItemsPerPage::class];

    /** @var array<string, class-string> */
    private array $classes = [];

    private readonly CacheDefinitionFactory $cacheFactory;

    private bool $isContentElement = false;

    /** @var list<class-string> Objects that make no sense in the current place */
    private array $unavailable = [];

    /** @var list<string> Fields that "!Input" can read */
    private array $inputFields = [];

    /**
     * @param array<string, string> $files Extension key => path of the YAML file
     */
    public function __construct(
        private readonly array $files,
    ) {
        $this->cacheFactory = new CacheDefinitionFactory();
    }

    public function process(ContainerBuilder $container): void
    {
        $this->collectClasses($container);

        foreach ($this->files as $extensionKey => $file) {
            $configuration = Yaml::parseFile($file, Yaml::PARSE_CUSTOM_TAGS) ?? [];

            foreach ($configuration['fieldButtons'] ?? [] as $name => $arguments) {
                $container->setDefinition(
                    'highlevel.' . $extensionKey . '.' . $name,
                    $this->explainErrors(
                        'field button "' . $name . '" in ' . $file,
                        fn(): Definition => $this->createButton($arguments)
                    )
                );
            }

            foreach ($configuration['contentElements'] ?? [] as $name => $arguments) {
                $container->addDefinitions(
                    $this->explainErrors(
                        'content element "' . $name . '" in ' . $file,
                        fn(): array => $this->createContentElement($extensionKey, $name, $arguments)
                    )
                );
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

    private function collectClasses(ContainerBuilder $container): void
    {
        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $name = $tags[0]['object'];

            if (isset($this->classes[$name])) {
                throw new \LogicException(
                    sprintf('Both %s and %s use #[YamlObject(\'%s\')].', $this->classes[$name], $class, $name),
                    1767267822
                );
            }

            if (!is_subclass_of($class, ValueProvider::class)) {
                InvokableSignature::parameters($class, InvokableSignature::VALUE, ['string', 'array']);
            }

            $this->classes[$name] = $class;
        }

        ksort($this->classes);
    }

    private function createButton(array $arguments): Definition
    {
        $action = $arguments['action'] ?? null;
        unset($arguments['action']);

        if (!is_string($action) && !$action instanceof TaggedValue) {
            throw new \InvalidArgumentException('"action" must be a class name or a tagged object.', 1767267811);
        }

        if (($arguments['field'] ?? null) instanceof TaggedValue && $arguments['field']->getTag() === 'Setting') {
            $setting = $arguments['field']->getValue();
            $arguments['field'] = new ExtensionSetting($setting['extension'], $setting['name']);
        }

        $this->isContentElement = false;
        $this->unavailable = [Input::class, ItemId::class, ...self::PAGINATION];
        $attribute = new FieldButton(...$arguments);
        $definition = is_string($action)
            ? new Definition($action)
            : (new Definition(ValueAction::class))->setArgument('$value', $this->convert($action, false));

        return $definition->setAutowired(true)->addTag(FieldButtonPass::TAG, $attribute->toArray());
    }

    /**
     * @return array<string, Definition> The definitions of the data and the data for single view pages by service ID
     */
    private function createContentElement(string $extensionKey, string $name, array $arguments): array
    {
        $id = 'highlevel.' . $extensionKey . '.element.' . $name;
        $definitions = [];
        $detail = $arguments['detail'] ?? null;
        $data = $arguments['data'] ?? null;
        $detailData = $detail['data'] ?? null;
        unset($arguments['data'], $arguments['detail'], $detail['data']);

        $this->isContentElement = true;
        $this->inputFields = array_keys($arguments['fields'] ?? []);

        if (isset($arguments['pagination'])) {
            $arguments['pagination'] = $this->createPagination($arguments['pagination'], $data);
        }

        if ($detailData !== null) {
            $this->unavailable = [FieldValue::class, FileContent::class, ...self::PAGINATION];
            $detail['data'] = $id . '.detail';
            $definitions[$id . '.detail'] = $this->createData($detailData);
        }

        if ($detail !== null) {
            $arguments['detail'] = new Detail(...$detail);
        }

        $this->unavailable = [
            FieldValue::class,
            FileContent::class,
            ItemId::class,
            ...(isset($arguments['pagination']) ? [] : self::PAGINATION),
        ];
        $configuration = (new ContentElement(...['name' => $name, ...$arguments]))->toArray();
        $definitions[$id] = $this->createData($data)->addTag(
            ContentElementPass::TAG,
            ['configuration' => $configuration, 'extension' => $extensionKey]
        );

        return $definitions;
    }

    private function createPagination(mixed $pagination, mixed $data): Pagination
    {
        if (!is_array($pagination)) {
            throw new \InvalidArgumentException('"pagination" needs options, such as "itemsPerPage".', 1767267867);
        }

        if (($pagination['itemsPerPage'] ?? null) instanceof TaggedValue) {
            $itemsPerPage = $pagination['itemsPerPage'];

            if ($itemsPerPage->getTag() !== 'Input' || !is_string($itemsPerPage->getValue()['name'] ?? null)) {
                throw new \InvalidArgumentException('"itemsPerPage" must be a number or "!Input".', 1767267868);
            }

            $pagination['itemsPerPage'] = new Input($itemsPerPage->getValue()['name']);
        }

        $pagination = new Pagination(...$pagination);

        // A PHP class can use the page number without anybody knowing, but in YAML it must be visible.
        if ($data instanceof TaggedValue) {
            if ($pagination->total === '' && $this->containsTag($data, ['PageNumber', 'PageOffset'], false)) {
                throw new \InvalidArgumentException(
                    '"!PageNumber" and "!PageOffset" load a part of the list, so "pagination" needs "total" '
                    . 'and "items".',
                    1767267869
                );
            }

            if ($pagination->total !== '' && !$this->containsTag($data, ['PageNumber', 'PageOffset'], true)) {
                throw new \InvalidArgumentException(
                    '"total" is for services that split the list. Use "!PageNumber" or "!PageOffset" in "data", '
                    . 'or remove "total".',
                    1767267870
                );
            }
        }

        return $pagination;
    }

    /**
     * @param list<string> $names
     * @param bool $orUnknown Also true for objects of other extensions, which can read the page number themselves
     */
    private function containsTag(mixed $value, array $names, bool $orUnknown): bool
    {
        if ($value instanceof TaggedValue) {
            $class = $this->classes[$value->getTag()] ?? null;
            $isUnknown = $orUnknown && $class !== null && !str_starts_with($class, 'Mabolek\\Highlevel\\Value\\');

            return $isUnknown
                || in_array($value->getTag(), $names, true)
                || $this->containsTag($value->getValue(), $names, $orUnknown);
        }

        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if ($this->containsTag($item, $names, $orUnknown)) {
                return true;
            }
        }

        return false;
    }

    private function createData(mixed $data): Definition
    {
        if (is_string($data)) {
            return ContentElementPass::createInvokable($data);
        }

        if (!$data instanceof TaggedValue) {
            throw new \InvalidArgumentException('"data" must be a class name or a tagged object.', 1767267836);
        }

        return $this->convert($data, false);
    }

    private function convert(mixed $value, bool $inSteps): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->convert($item, $inSteps), $value);
        }

        if (!$value instanceof TaggedValue) {
            return $value;
        }

        $name = $value->getTag();
        $class = $this->findClass($name);
        $this->checkAvailability($name, $class, $value->getValue(), $inSteps);

        return match ($class) {
            Steps::class => $this->convertSteps($value->getValue()),
            Cache::class => $this->convertCache($this->getArguments($value), $inSteps),
            RestRequest::class => $this->convertRequest($this->getArguments($value), $inSteps),
            StdWrap::class => $this->convertStdWrap($this->getArguments($value), $inSteps),
            default => $this->convertObject($name, $class, $this->getArguments($value), $inSteps),
        };
    }

    /**
     * @return class-string
     * @throws \InvalidArgumentException
     */
    private function findClass(string $name): string
    {
        return $this->classes[$name] ?? throw new \InvalidArgumentException(
            'Unknown object "!' . $name . '". Available: !' . implode(', !', array_keys($this->classes)) . '.',
            1767267813
        );
    }

    private function checkAvailability(string $name, string $class, mixed $arguments, bool $inSteps): void
    {
        if (in_array($class, $this->unavailable, true)) {
            throw new \InvalidArgumentException('"!' . $name . '" cannot be used here.', 1767267837);
        }

        if ($class === Input::class && !in_array($arguments['name'] ?? null, $this->inputFields, true)) {
            throw new \InvalidArgumentException(
                '"!Input" needs the "name" of a field. Available: ' . implode(', ', $this->inputFields) . '.',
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

    private function convertCache(array $arguments, bool $inSteps): Definition
    {
        if (!isset($arguments['value'])) {
            throw new \InvalidArgumentException(
                '"!Cache" needs a "value". Only as a step of its own does it remember the steps before it.',
                1767267850
            );
        }

        $value = $this->convert($arguments['value'], $inSteps);
        unset($arguments['value']);

        return $this->cacheFactory->create($value, $arguments);
    }

    private function convertRequest(array $arguments, bool $inSteps): Definition
    {
        if (isset($arguments['json']) && !isset($arguments['method'])) {
            throw new \InvalidArgumentException(
                '"!RestRequest" with "json" also needs a "method", such as POST. '
                . 'The default is GET, which sends no data.',
                1767267871
            );
        }

        $cache = $arguments['cache'] ?? null;
        unset($arguments['cache']);
        $request = $this->convertObject('RestRequest', RestRequest::class, $arguments, $inSteps);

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

    private function convertStdWrap(array $arguments, bool $inSteps): Definition
    {
        $functions = array_diff_key($arguments, ['value' => true]);
        StdWrap::validate(array_keys($functions));

        return $this->convertObject(
            'StdWrap',
            StdWrap::class,
            [...array_intersect_key($arguments, ['value' => true]), 'functions' => $functions],
            $inSteps
        );
    }

    /**
     * @param class-string $class
     * @throws \InvalidArgumentException
     */
    private function convertObject(string $name, string $class, array $arguments, bool $inSteps): Definition
    {
        if (!isset($arguments['value']) && $this->needsValue($class)) {
            if (!$inSteps) {
                throw new \InvalidArgumentException('"!' . $name . '" needs a "value".', 1767267823);
            }

            $arguments['value'] = new TaggedValue('Previous', '');
        }

        $arguments = array_map(fn(mixed $argument): mixed => $this->convert($argument, $inSteps), $arguments);

        return is_subclass_of($class, ValueProvider::class)
            ? DefinitionFactory::create($class, $arguments)
            : $this->createInvokable($name, $class, $arguments);
    }

    private function createInvokable(string $name, string $class, array $arguments): Definition
    {
        $parameters = InvokableSignature::parameters($class, InvokableSignature::VALUE, ['string', 'array']);
        $value = [];
        $wrongParameters = $this->isContentElement ? [FieldContext::class, File::class] : [ElementContext::class];

        if (array_intersect($wrongParameters, $parameters) !== []) {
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

    private function convertSteps(mixed $steps): Definition
    {
        if (!is_array($steps) || $steps === [] || !array_is_list($steps)) {
            throw new \InvalidArgumentException('"!Steps" needs a list of objects.', 1767267816);
        }

        $definitions = [];

        foreach ($steps as $index => $step) {
            if (!$step instanceof TaggedValue) {
                throw new \InvalidArgumentException('Step ' . ($index + 1) . ' is not an object.', 1767267817);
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

            $definition = $this->convert($step, true);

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
                || array_intersect([FieldContext::class, ElementContext::class], $arguments['$parameters'] ?? []) !== []
            ) {
                return true;
            }

            // In nested steps, only the first step can see the result from outside.
            $value = $value->getClass() === Steps::class ? [$arguments['$steps'][0]] : $arguments;
        }

        return is_array($value) && array_filter($value, $this->usesPrevious(...)) !== [];
    }
}
