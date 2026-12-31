<?php

declare(strict_types=1);

use Mabolek\Highlevel\DependencyInjection\ConsumerServices;
use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Mabolek\Highlevel\Integration\Button\ButtonIntegration;
use Mabolek\Highlevel\Integration\ContentElement\ContentElementIntegration;
use Mabolek\Highlevel\Integration\DashboardWidget\DashboardWidgetIntegration;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonIntegration;
use Mabolek\Highlevel\Integration\FieldInformation\FieldInformationIntegration;
use Mabolek\Highlevel\Value\YamlValue;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    [$yamlFiles, $namespaces] = ConsumerServices::register($container);

    $integrations = [
        new FieldButtonIntegration(),
        new FieldInformationIntegration(),
        new ButtonIntegration(),
        new DashboardWidgetIntegration($namespaces),
        new ContentElementIntegration($namespaces),
    ];

    foreach ($integrations as $integration) {
        $integration->register($builder);
    }

    $builder->registerAttributeForAutoconfiguration(
        YamlValue::class,
        static function (ChildDefinition $definition, YamlValue $attribute): void {
            $definition->addTag(YamlPass::TAG, ['name' => $attribute->name]);
        }
    );

    // Creates services for the integrations, so it needs a higher priority than their own compiler passes.
    $builder->addCompilerPass(new YamlPass($yamlFiles, $integrations), priority: 10);
};
