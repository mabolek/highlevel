<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Registry;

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
        private ContainerInterface $actions,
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

    public function action(string $identifier): callable
    {
        return $this->actions->get($this->buttons[$identifier]['service']);
    }
}
