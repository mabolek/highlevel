<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

use Psr\Container\ContainerInterface;

/**
 * All integrations of one kind. Filled at container build time by FieldPass.
 */
abstract readonly class Registry
{
    /**
     * @param array<string, array> $entries Identifier => IntegrationAttribute::toArray(), "service", and "parameters"
     */
    public function __construct(
        private ContainerInterface $values,
        private array $entries = [],
    ) {
    }

    public function all(): array
    {
        return $this->entries;
    }

    public function get(string $identifier): ?array
    {
        return $this->entries[$identifier] ?? null;
    }

    public function getValue(string $identifier): callable
    {
        return $this->values->get($this->entries[$identifier]['service']);
    }
}
