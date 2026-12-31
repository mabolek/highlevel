<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Integration\Registry;

/**
 * Everything of one kind that belongs to form fields.
 */
abstract readonly class FieldRegistry extends Registry
{
    /** Where this kind is in the TCA of a field, for example "fieldControl" */
    public const TCA_KEY = '';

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
