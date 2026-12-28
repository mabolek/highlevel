<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\DependencyInjection\InvokableSignature;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects all #[FieldButton] classes and validates them, so mistakes surface on cache warmup and not on click.
 */
final class FieldButtonPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.field_button';

    public function process(ContainerBuilder $container): void
    {
        $buttons = [];
        $references = [];

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $parameters = InvokableSignature::parameters($class, FieldButtonIntegration::PARAMETERS, ['string']);
            $references[$id] = new Reference($id);

            foreach ($tags as $index => $tag) {
                $identifier = strtolower(str_replace(['\\', '.'], '-', $id)) . ($index > 0 ? '-' . $index : '');

                $buttons[$identifier] = [...$tag, 'service' => $id, 'parameters' => $parameters];
            }
        }

        $container->getDefinition(FieldButtonRegistry::class)
            ->setArgument('$values', ServiceLocatorTagPass::register($container, $references))
            ->setArgument('$buttons', $buttons);
    }
}
