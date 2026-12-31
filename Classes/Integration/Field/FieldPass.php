<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Context\FolderContext;
use Mabolek\Highlevel\DependencyInjection\InvokableSignature;
use Mabolek\Highlevel\Integration\Button\FolderButton;
use Mabolek\Highlevel\Integration\FieldInformation\FieldInformation;
use Mabolek\Highlevel\Integration\IntegrationAttribute;
use Mabolek\Highlevel\Integration\Registry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use TYPO3\CMS\Core\Resource\File;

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
            $references[$id] = new Reference($id);

            foreach ($tags as $index => $tag) {
                $identifier = strtolower(str_replace(['\\', '.'], '-', $id)) . ($index > 0 ? '-' . $index : '');

                $entries[$identifier] = [
                    ...$tag,
                    'service' => $id,
                    'parameters' => $this->findParameters($class, $tag['kind']),
                ];
            }
        }

        $container->getDefinition($this->registryClass)
            ->setArgument('$values', ServiceLocatorTagPass::register($container, $references))
            ->setArgument('$entries', $entries);
    }

    /**
     * @param class-string<IntegrationAttribute> $attributeClass
     * @return list<string> What __invoke() of a class can ask for
     */
    public static function getParameters(string $attributeClass): array
    {
        return $attributeClass === FolderButton::class
            ? [FolderContext::class]
            : ['string', File::class, FieldContext::class];
    }

    /**
     * @param class-string<IntegrationAttribute> $attributeClass
     * @return list<string>
     */
    private function findParameters(string $class, string $attributeClass): array
    {
        return $class === InvokableFieldValue::class
            ? [Context::class]
            : InvokableSignature::parameters(
                $class,
                self::getParameters($attributeClass),
                $attributeClass === FieldInformation::class
                    ? ['string', 'int', 'float']
                    : ['string', 'int', 'float', File::class]
            );
    }
}
