<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\DashboardWidget;

use Mabolek\Highlevel\DependencyInjection\ConsumerServices;
use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use TYPO3\CMS\Dashboard\WidgetRegistry;

/**
 * Creates a widget for each attribute and each entry in YAML. Does nothing if the dashboard is not installed, so an
 * extension can have widgets without requiring it.
 */
final class DashboardWidgetPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.dashboard_widget';
    private const CORE_TAG = 'dashboard.widget';

    /**
     * @param array<string, string> $namespaces Namespace => extension key
     */
    public function __construct(
        private readonly array $namespaces,
    ) {
    }

    public function process(ContainerBuilder $container): void
    {
        $isInstalled = $container->hasDefinition(WidgetRegistry::class);
        $icons = [];

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $isValueProvider = is_subclass_of($class, ValueProvider::class);
            $value = $isValueProvider ? new Reference($id) : DashboardWidgetIntegration::createInvokable($class);

            foreach ($tags as $index => $tag) {
                $identifier = 'widget-' . strtolower(str_replace(['\\', '.'], '-', $id))
                    . ($index > 0 ? '-' . $index : '');
                $widget = $tag['configuration'];
                $widget['extension'] = $tag['extension']
                    ?? ConsumerServices::findExtensionKey($class, $this->namespaces);

                if (!$isInstalled) {
                    continue;
                }

                $icons[$identifier] = $widget['icon'];
                $container->setDefinition($identifier, $this->createWidget($identifier, $widget, $value));
            }
        }

        $container->getDefinition(RegisterDashboardWidgetIcons::class)->setArgument('$icons', $icons);
    }

    private function createWidget(string $identifier, array $widget, Reference|Definition $value): Definition
    {
        return (new Definition(DashboardWidgetRenderer::class))
            ->setAutowired(true)
            ->setArgument('$widget', $widget)
            ->setArgument('$value', $value)
            ->addTag(self::CORE_TAG, [
                'identifier' => $identifier,
                'groupNames' => $widget['group'],
                'title' => $widget['label'],
                'description' => $widget['description'],
                'iconIdentifier' => str_starts_with($widget['icon'], 'EXT:') ? $identifier : $widget['icon'],
                'height' => $widget['height'],
                'width' => $widget['width'],
            ]);
    }
}
