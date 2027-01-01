<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\DependencyInjection\ValueConverter;
use Mabolek\Highlevel\DependencyInjection\ValueScope;
use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Integration\IntegrationAttribute;
use Mabolek\Highlevel\Integration\Registry;
use Mabolek\Highlevel\Settings\ExtensionSetting;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Pagination\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\Pagination\PageNumber;
use Mabolek\Highlevel\Value\Source\Pagination\PageOffset;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;

/**
 * Something that uses a record or one of its fields. The name of the YAML tag is the short name of the attribute.
 */
abstract class FieldIntegration implements Integration
{
    /**
     * @return list<class-string<IntegrationAttribute>>
     */
    abstract protected function getAttributeClasses(): array;

    /**
     * @return class-string<Registry>
     */
    abstract protected function getRegistryClass(): string;

    public function register(ContainerBuilder $builder): void
    {
        $tag = $this->getRegistryClass();

        foreach ($this->getAttributeClasses() as $attributeClass) {
            $builder->registerAttributeForAutoconfiguration(
                $attributeClass,
                static function (ChildDefinition $definition, IntegrationAttribute $attribute) use ($tag): void {
                    $definition->addTag($tag, $attribute->toArray());
                }
            );
        }

        $builder->addCompilerPass(new FieldPass($tag));
    }

    public function getYamlTags(): array
    {
        return array_map(self::getYamlTag(...), $this->getAttributeClasses());
    }

    /**
     * @param class-string $attributeClass
     */
    private static function getYamlTag(string $attributeClass): string
    {
        return (new \ReflectionClass($attributeClass))->getShortName();
    }

    /**
     * @return array<string, Definition>
     * @throws \InvalidArgumentException
     */
    public function createFromYaml(
        string $yamlTag,
        string $extensionKey,
        string $name,
        array $arguments,
        ValueConverter $converter,
    ): array {
        $value = $arguments['value'] ?? null;
        unset($arguments['value']);

        if (($arguments['field'] ?? null) instanceof TaggedValue && $arguments['field']->getTag() === 'Setting') {
            $setting = $arguments['field']->getValue();
            $arguments['field'] = new ExtensionSetting($setting['extension'], $setting['name']);
        }

        $attributeClass = array_combine($this->getYamlTags(), $this->getAttributeClasses())[$yamlTag];
        $attribute = new $attributeClass(...$arguments);

        if (is_string($value)) {
            $definition = new Definition($value);
        } else {
            $scope = $this->createScope($attributeClass, array_keys($arguments['fields'] ?? []));
            $definition = (new Definition(InvokableFieldValue::class))
                ->setArgument('$value', $converter->convert($value, $scope));
        }

        return [
            'highlevel.' . $extensionKey . '.' . $name => $definition
                ->setAutowired(true)
                ->addTag($this->getRegistryClass(), $attribute->toArray()),
        ];
    }

    private function createScope(string $attributeClass, array $inputFields): ValueScope
    {
        return new ValueScope(
            FieldPass::getParameters($attributeClass),
            [
                ItemId::class,
                ItemsPerPage::class,
                PageNumber::class,
                PageOffset::class,
                ...$this->getUnavailableValues($attributeClass),
            ],
            $inputFields
        );
    }

    /**
     * @param class-string<IntegrationAttribute> $attributeClass
     * @return list<class-string> Values that cannot be used, in addition to those that belong to lists
     */
    protected function getUnavailableValues(string $attributeClass): array
    {
        return [];
    }
}
