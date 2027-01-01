<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\DashboardWidget;

use Mabolek\Highlevel\Context\DashboardWidgetContext;
use Mabolek\Highlevel\DependencyInjection\InvokableSignature;
use Mabolek\Highlevel\DependencyInjection\ValueConverter;
use Mabolek\Highlevel\DependencyInjection\ValueScope;
use Mabolek\Highlevel\Integration\Integration;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\File;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Pagination\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\Pagination\PageNumber;
use Mabolek\Highlevel\Value\Source\Pagination\PageOffset;
use Mabolek\Highlevel\Value\Source\RecordField;
use Mabolek\Highlevel\Value\Transform\SaveFile;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Widgets for the dashboard: #[DashboardWidget], or "!DashboardWidget" in YAML.
 */
final class DashboardWidgetIntegration implements Integration
{
    /**
     * @param array<string, string> $namespaces Namespace => extension key
     */
    public function __construct(
        private readonly array $namespaces = [],
    ) {
    }

    public function register(ContainerBuilder $builder): void
    {
        $builder->registerAttributeForAutoconfiguration(
            DashboardWidget::class,
            static function (ChildDefinition $definition, DashboardWidget $attribute): void {
                $definition->addTag(DashboardWidgetPass::TAG, ['configuration' => $attribute->toArray()]);
            }
        );

        // After YamlPass and before the pass of the dashboard, which collects the widgets
        $builder->addCompilerPass(new DashboardWidgetPass($this->namespaces), priority: 5);
    }

    public function getYamlTags(): array
    {
        return ['DashboardWidget'];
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

        $configuration = (new DashboardWidget(...$arguments))->toArray();
        $definition = is_string($value)
            ? self::createInvokable($value)
            : $converter->convert($value, new ValueScope(
                ['string', DashboardWidgetContext::class],
                [
                    SaveFile::class,
                    FieldValue::class,
                    File::class,
                    ItemId::class,
                    ItemsPerPage::class,
                    PageNumber::class,
                    PageOffset::class,
                    RecordField::class,
                ],
                array_keys($configuration['fields'])
            ));

        return [
            'highlevel.' . $extensionKey . '.' . $name => $definition
                ->addTag(DashboardWidgetPass::TAG, ['configuration' => $configuration, 'extension' => $extensionKey]),
        ];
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
                InvokableSignature::parameters(
                    $class,
                    [DashboardWidgetContext::class],
                    ['string', 'int', 'float', 'array']
                )
            );
    }
}
