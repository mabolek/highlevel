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

    /**
     * @return list<string> All fields that have the button, as "table.field"
     */
    public function getTargets(string $identifier): array
    {
        $targets = [];

        foreach ($GLOBALS['TCA'] as $table => $tableConfiguration) {
            foreach ($tableConfiguration['columns'] ?? [] as $field => $column) {
                if (isset($column['config']['fieldControl'][$identifier])) {
                    $targets[] = $table . '.' . $field;
                }
            }
        }

        return $targets;
    }

    public function getValue(string $identifier): callable
    {
        return $this->values->get($this->buttons[$identifier]['service']);
    }
}
