<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\DependencyInjection\InvokableSignature;
use Mabolek\Highlevel\Integration\Registry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects the classes and YAML entries of one kind and validates them, so mistakes surface on cache warmup and not
 * when somebody uses them.
 */
final class FieldPass implements CompilerPassInterface
{
    /**
     * @param class-string<Registry> $registryClass Also the name of the tag
     */
    public function __construct(
        private readonly string $registryClass,
    ) {
    }

    public function process(ContainerBuilder $container): void
    {
        $entries = [];
        $references = [];

        foreach ($container->findTaggedServiceIds($this->registryClass) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $parameters = InvokableSignature::parameters(
                $class,
                FieldIntegration::PARAMETERS,
                ['string', 'int', 'float']
            );
            $references[$id] = new Reference($id);

            foreach ($tags as $index => $tag) {
                $identifier = strtolower(str_replace(['\\', '.'], '-', $id)) . ($index > 0 ? '-' . $index : '');

                $entries[$identifier] = [...$tag, 'service' => $id, 'parameters' => $parameters];
            }
        }

        $container->getDefinition($this->registryClass)
            ->setArgument('$values', ServiceLocatorTagPass::register($container, $references))
            ->setArgument('$entries', $entries);
    }
}
