<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Psr\Container\ContainerInterface;

/**
 * Filled at container build time by FieldButtonPass.
 */
final readonly class FieldButtonRegistry
{
    /**
     * @param array<string, array> $buttons Identifier => FieldButton::toArray() with "service" and "parameters"
     */
    public function __construct(
        private ContainerInterface $values,
        private array $buttons = [],
    ) {
    }

    public function all(): array
    {
        return $this->buttons;
    }

    public function get(string $identifier): ?array
    {
        return $this->buttons[$identifier] ?? null;
    }

    public function getValue(string $identifier): callable
    {
        return $this->values->get($this->buttons[$identifier]['service']);
    }
}
