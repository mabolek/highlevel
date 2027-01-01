<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\DependencyInjection\InvokableSignature;
use Mabolek\Highlevel\DependencyInjection\ValueConverter;
use Mabolek\Highlevel\DependencyInjection\ValueScope;
use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\File;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Pagination\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\Pagination\PageNumber;
use Mabolek\Highlevel\Value\Source\Pagination\PageOffset;
use Mabolek\Highlevel\Value\Transform\SaveFile;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;

/**
 * Content elements rendered with a Fluid template: #[ItemContentElement] and #[ListContentElement], or
 * "!ItemContentElement" and "!ListContentElement" in YAML.
 */
final class ContentElementIntegration implements Integration
{
    private const PAGINATION = [PageNumber::class, PageOffset::class, ItemsPerPage::class];

    /**
     * @param array<string, string> $namespaces Namespace => extension key
     */
    public function __construct(
        private readonly array $namespaces = [],
    ) {
    }

    public function register(ContainerBuilder $builder): void
    {
        foreach ([ItemContentElement::class, ListContentElement::class] as $attributeClass) {
            $builder->registerAttributeForAutoconfiguration(
                $attributeClass,
                static function (ChildDefinition $definition, ContentElement $attribute): void {
                    $definition->addTag(ContentElementPass::TAG, ['configuration' => $attribute->toArray()]);
                }
            );
        }

        $builder->addCompilerPass(new ContentElementPass($this->namespaces));
    }

    public function getYamlTags(): array
    {
        return ['ItemContentElement', 'ListContentElement'];
    }

    /**
     * @return array<string, Definition> The value and the value for single view pages by service ID
     * @throws \InvalidArgumentException
     */
    public function createFromYaml(
        string $yamlTag,
        string $extensionKey,
        string $name,
        array $arguments,
        ValueConverter $converter,
    ): array {
        $id = 'highlevel.' . $extensionKey . '.contentElement.' . $name;
        $definitions = [];
        $singleView = $arguments['singleView'] ?? null;
        $value = $arguments['value'] ?? null;
        $singleViewValue = $singleView['value'] ?? null;
        $inputFields = array_keys($arguments['fields'] ?? []);
        unset($arguments['value'], $arguments['singleView'], $singleView['value']);

        if (isset($arguments['pagination'])) {
            $arguments['pagination'] = $this->createPagination($arguments['pagination'], $value, $converter);
        }

        if ($singleViewValue !== null) {
            $singleView['value'] = $id . '.singleView';
            $definitions[$id . '.singleView'] = $this->createValue(
                $singleViewValue,
                $converter,
                $this->createScope($inputFields, self::PAGINATION)
            );
        }

        if ($singleView !== null) {
            $arguments['singleView'] = new SingleView(...$singleView);
        }

        $attributeClass = $yamlTag === 'ListContentElement' ? ListContentElement::class : ItemContentElement::class;
        $configuration = (new $attributeClass(...['name' => $name, ...$arguments]))->toArray();
        $unavailable = [ItemId::class, ...(isset($arguments['pagination']) ? [] : self::PAGINATION)];
        $definitions[$id] = $this
            ->createValue($value, $converter, $this->createScope($inputFields, $unavailable))
            ->addTag(ContentElementPass::TAG, ['configuration' => $configuration, 'extension' => $extensionKey]);

        return $definitions;
    }

    /**
     * Wraps classes with an __invoke() method, so that every value is a ValueProvider.
     *
     * @throws \LogicException
     */
    public static function createInvokable(string $class): Definition
    {
        return (new Definition(InvokableValue::class))
            ->setAutowired(true)
            ->setArgument('$object', (new Definition($class))->setAutowired(true))
            ->setArgument(
                '$parameters',
                InvokableSignature::parameters($class, [ContentElementContext::class], ['array'])
            );
    }

    private function createValue(mixed $value, ValueConverter $converter, ValueScope $scope): Definition
    {
        return is_string($value) ? self::createInvokable($value) : $converter->convert($value, $scope);
    }

    /**
     * @param list<string> $inputFields
     * @param list<class-string> $unavailable
     */
    private function createScope(array $inputFields, array $unavailable): ValueScope
    {
        return new ValueScope(
            ['string', ContentElementContext::class],
            [FieldValue::class, File::class, SaveFile::class, ...$unavailable],
            $inputFields
        );
    }

    private function createPagination(mixed $pagination, mixed $value, ValueConverter $converter): Pagination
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
        if (!$value instanceof TaggedValue) {
            return $pagination;
        }

        if ($pagination->total === '' && $converter->contains($value, ['PageNumber', 'PageOffset'], false)) {
            throw new \InvalidArgumentException(
                '"!PageNumber" and "!PageOffset" load a part of the list, so "pagination" needs "total" and "items".',
                1767267869
            );
        }

        if ($pagination->total !== '' && !$converter->contains($value, ['PageNumber', 'PageOffset'], true)) {
            throw new \InvalidArgumentException(
                '"total" is for services that split the list. Use "!PageNumber" or "!PageOffset" in "value", '
                . 'or remove "total".',
                1767267870
            );
        }

        return $pagination;
    }
}
