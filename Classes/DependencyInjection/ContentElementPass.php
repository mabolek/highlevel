<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Registry\ContentElementRegistry;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\ValueProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects the content elements from #[ContentElement] classes and from YAML.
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
            $element = $tags[0]['configuration'];
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $extensionKey = $tags[0]['extension'] ?? $this->findExtensionKey($class);
            $contentType = strtolower(str_replace('_', '', $extensionKey) . '_' . $element['name']);

            if (isset($elements[$contentType])) {
                throw new \LogicException('There are two content elements called "' . $contentType . '".', 1767267834);
            }

            $references[$contentType] = $this->createReference($container, $id, $class);

            if (($element['detail']['data'] ?? '') !== '') {
                $detailId = $element['detail']['data'];
                $detailClass = $container->hasDefinition($detailId)
                    ? $container->getDefinition($detailId)->getClass() ?? $detailId
                    : $detailId;

                $references[$contentType . '.detail'] = $this->createReference($container, $detailId, $detailClass);
            }

            $elements[$contentType] = [...$element, 'extension' => $extensionKey];
        }

        $container->getDefinition(ContentElementRegistry::class)
            ->setArgument('$data', ServiceLocatorTagPass::register($container, $references))
            ->setArgument('$elements', $elements);
    }

    /**
     * Wraps classes with an __invoke() method, so that all data is a ValueProvider.
     */
    public static function createInvokable(string $class): Definition
    {
        return (new Definition(InvokableValue::class))
            ->setAutowired(true)
            ->setArgument('$object', (new Definition($class))->setAutowired(true))
            ->setArgument(
                '$parameters',
                InvokableSignature::parameters($class, InvokableSignature::CONTENT_ELEMENT, ['array'])
            );
    }

    private function createReference(ContainerBuilder $container, string $id, string $class): Reference
    {
        if (is_subclass_of($class, ValueProvider::class)) {
            return new Reference($id);
        }

        $container->setDefinition('highlevel.content_element.' . $id, self::createInvokable($class));

        return new Reference('highlevel.content_element.' . $id);
    }

    private function findExtensionKey(string $class): string
    {
        foreach ($this->namespaces as $namespace => $extensionKey) {
            if (str_starts_with($class, $namespace)) {
                return $extensionKey;
            }
        }

        throw new \LogicException(
            $class . ' has #[ContentElement], but its extension does not require mabolek/highlevel in composer.json.',
            1767267835
        );
    }
}
