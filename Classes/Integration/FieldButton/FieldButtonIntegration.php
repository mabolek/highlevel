<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\DependencyInjection\ValueConverter;
use Mabolek\Highlevel\DependencyInjection\ValueScope;
use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Settings\ExtensionSetting;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\PageNumber;
use Mabolek\Highlevel\Value\Source\PageOffset;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Yaml\Tag\TaggedValue;
use TYPO3\CMS\Core\Resource\File;

/**
 * Buttons next to backend form fields: #[FieldButton] and "fieldButtons" in YAML.
 */
final class FieldButtonIntegration implements Integration
{
    public const PARAMETERS = ['string', File::class, FieldContext::class];

    public function register(ContainerBuilder $builder): void
    {
        $builder->registerAttributeForAutoconfiguration(
            FieldButton::class,
            static function (ChildDefinition $definition, FieldButton $attribute): void {
                $definition->addTag(FieldButtonPass::TAG, $attribute->toArray());
            }
        );

        $builder->addCompilerPass(new FieldButtonPass());
    }

    public function getYamlKeys(): array
    {
        return ['fieldButtons' => 'field button'];
    }

    /**
     * @return array<string, Definition>
     * @throws \InvalidArgumentException
     */
    public function createFromYaml(
        string $yamlKey,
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

        $attribute = new FieldButton(...$arguments);
        $definition = is_string($value)
            ? new Definition($value)
            : (new Definition(FieldButtonValue::class))
            ->setArgument('$value', $converter->convert($value, $this->createScope()));

        return [
            'highlevel.' . $extensionKey . '.' . $name => $definition
                ->setAutowired(true)
                ->addTag(FieldButtonPass::TAG, $attribute->toArray()),
        ];
    }

    private function createScope(): ValueScope
    {
        return new ValueScope(
            self::PARAMETERS,
            [Input::class, ItemId::class, ItemsPerPage::class, PageNumber::class, PageOffset::class]
        );
    }
}
