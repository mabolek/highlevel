<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects the content elements from attributes and from YAML.
 */
final class ContentElementPass implements CompilerPassInterface
{
    public const TAG = 'highlevel.content_element';

    /**
     * @param array<string, string> $namespaces Namespace => extension key
     */
    public function __construct(
        private readonly array $namespaces,
    ) {
    }

    public function process(ContainerBuilder $container): void
    {
        $elements = [];
        $references = [];

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            foreach ($tags as $tag) {
                $element = $tag['configuration'];
                $class = $container->getDefinition($id)->getClass() ?? $id;
                $extensionKey = $tag['extension'] ?? $this->findExtensionKey($class);
                $contentType = strtolower(str_replace('_', '', $extensionKey) . '_' . $element['name']);

                if (isset($elements[$contentType])) {
                    throw new \LogicException(
                        'There are two content elements called "' . $contentType . '".',
                        1767267834
                    );
                }

                $elements[$contentType] = [...$element, 'extension' => $extensionKey];
                $references[$contentType] = $this->createReference($container, $id);

                if (($element['singleView']['value'] ?? '') !== '') {
                    $references[$contentType . '.singleView'] = $this->createReference(
                        $container,
                        $element['singleView']['value']
                    );
                }
            }
        }

        $container->getDefinition(ContentElementRegistry::class)
            ->setArgument('$values', ServiceLocatorTagPass::register($container, $references))
            ->setArgument('$elements', $elements);
    }

    private function createReference(ContainerBuilder $container, string $id): Reference
    {
        $class = $container->hasDefinition($id) ? $container->getDefinition($id)->getClass() ?? $id : $id;

        if (is_subclass_of($class, ValueProvider::class)) {
            return new Reference($id);
        }

        $invokableId = 'highlevel.content_element.' . $id;
        $container->setDefinition($invokableId, ContentElementIntegration::createInvokable($class));

        return new Reference($invokableId);
    }

    private function findExtensionKey(string $class): string
    {
        foreach ($this->namespaces as $namespace => $extensionKey) {
            if (str_starts_with($class, $namespace)) {
                return $extensionKey;
            }
        }

        throw new \LogicException(
            $class . ' is a content element, but its extension does not require mabolek/highlevel in composer.json.',
            1767267835
        );
    }
}
