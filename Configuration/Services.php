<?php

declare(strict_types=1);

use Mabolek\Highlevel\DependencyInjection\ConsumerServices;
use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Mabolek\Highlevel\Integration\ContentElement\ContentElementIntegration;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonIntegration;
use Mabolek\Highlevel\Value\YamlObject;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    [$yamlFiles, $namespaces] = ConsumerServices::register($container);

    $integrations = [
        new FieldButtonIntegration(),
        new ContentElementIntegration($namespaces),
    ];

    foreach ($integrations as $integration) {
        $integration->register($builder);
    }

    $builder->registerAttributeForAutoconfiguration(
        YamlObject::class,
        static function (ChildDefinition $definition, YamlObject $attribute): void {
            $definition->addTag(YamlPass::TAG, ['object' => $attribute->name]);
        }
    );

    // Creates services for the integrations, so it needs a higher priority than their own compiler passes.
    $builder->addCompilerPass(new YamlPass($yamlFiles, $integrations), priority: 10);
};
