<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Value\ValueProvider;
use Psr\Container\ContainerInterface;

/**
 * Filled at container build time by ContentElementPass.
 */
final readonly class ContentElementRegistry
{
    /**
     * @param array<string, array> $elements Content type => configuration, see ContentElement::toArray()
     */
    public function __construct(
        private ContainerInterface $values,
        private array $elements = [],
    ) {
    }

    public function all(): array
    {
        return $this->elements;
    }

    public function get(string $contentType): array
    {
        return $this->elements[$contentType];
    }

    public function getValue(string $contentType): ValueProvider
    {
        return $this->values->get($contentType);
    }

    public function getSingleViewValue(string $contentType): ValueProvider
    {
        return $this->values->get($contentType . '.singleView');
    }
}
