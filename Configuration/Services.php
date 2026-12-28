<?php

declare(strict_types=1);

use Mabolek\Highlevel\Attribute\ContentElement;
use Mabolek\Highlevel\Attribute\FieldButton;
use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\DependencyInjection\ConsumerServices;
use Mabolek\Highlevel\DependencyInjection\ContentElementPass;
use Mabolek\Highlevel\DependencyInjection\FieldButtonPass;
use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    $builder->registerAttributeForAutoconfiguration(
        FieldButton::class,
        static function (ChildDefinition $definition, FieldButton $attribute): void {
            $definition->addTag(FieldButtonPass::TAG, $attribute->toArray());
        }
    );

    $builder->registerAttributeForAutoconfiguration(
        YamlObject::class,
        static function (ChildDefinition $definition, YamlObject $attribute): void {
            $definition->addTag(YamlPass::TAG, ['object' => $attribute->name]);
        }
    );

    $builder->registerAttributeForAutoconfiguration(
        ContentElement::class,
        static function (ChildDefinition $definition, ContentElement $attribute): void {
            $definition->addTag(ContentElementPass::TAG, ['configuration' => $attribute->toArray()]);
        }
    );

    // YamlPass creates field buttons and content elements, so it needs a higher priority than the other two.
    [$yamlFiles, $namespaces] = ConsumerServices::register($container);

    $builder->addCompilerPass(new YamlPass($yamlFiles), priority: 10);
    $builder->addCompilerPass(new FieldButtonPass());
    $builder->addCompilerPass(new ContentElementPass($namespaces));
};
