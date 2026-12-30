<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Psr\Container\ContainerInterface;

/**
 * Everything of one kind that belongs to form fields. Filled at container build time by FieldPass.
 */
abstract readonly class FieldRegistry
{
    /** Where this kind is in the TCA of a field, for example "fieldControl" */
    public const TCA_KEY = '';

    /**
     * @param array<string, array> $entries Identifier => FieldAttribute::toArray() with "service" and "parameters"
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

    public function isInField(string $identifier, string $table, string $field): bool
    {
        return isset($GLOBALS['TCA'][$table]['columns'][$field]['config'][static::TCA_KEY][$identifier]);
    }

    /**
     * @return list<string> All fields with this entry, as "table.field"
     */
    public function getTargets(string $identifier): array
    {
        $targets = [];

        foreach ($GLOBALS['TCA'] as $table => $tableConfiguration) {
            foreach (array_keys($tableConfiguration['columns'] ?? []) as $field) {
                if ($this->isInField($identifier, $table, $field)) {
                    $targets[] = $table . '.' . $field;
                }
            }
        }

        return $targets;
    }
}
