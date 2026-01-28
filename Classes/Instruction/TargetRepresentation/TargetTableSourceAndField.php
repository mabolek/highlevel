<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\TargetRepresentation;

use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * A representation of a table source field and optional target field. If no target field is specified, the source field
 * is used as the target field.
 */
final readonly class TargetTableSourceAndField extends AbstractTargetRepresentation
{
    public function __construct(
        private string $table,
        private string $sourceField,
        private ?string $targetField = null,
    ) {}

    public function getSourceField(): string
    {
        return $this->sourceField;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getTargetField(): string
    {
        return $this->targetField ?? $this->sourceField;
    }

    public function isValidSchema(): bool
    {
        return isset($GLOBALS['TCA'][$this->getTable()])
            && (
                $this->getSourceField() === 'uid'
                || isset($GLOBALS['TCA'][$this->getTable()]['columns'][$this->getSourceField()])
            )
            && isset($GLOBALS['TCA'][$this->getTable()]['columns'][$this->getTargetField()]);
    }

    public function __toString(): string
    {
        return $this->table . '.' . $this->sourceField . ($this->targetField === null ? '' : ':' . $this->targetField);
    }

    public function isDistinct(): bool
    {
        return !in_array('*', [$this->getTable(), $this->getSourceField(), $this->getTargetField()], true);
    }

    public function getDistinct(): array
    {
        if ($this->isDistinct()) {
            return [$this];
        }

        $tableNames = [$this->getTable()];

        if ($this->getTable() === '*') {
            $tableNames = array_keys($GLOBALS['TCA']);
        }

        $distinctRepresentations = [];

        foreach ($tableNames as $tableName) {
            if (!isset($GLOBALS['TCA'][$tableName])) {
                continue;
            }

            $sourceFields = $this->resolveFields($tableName, $this->getSourceField());
            $targetFields = $sourceFields;

            if ($this->getTargetField() !== null) {
                $targetFields = $this->resolveFields($tableName, $this->getTargetField());
            }

            foreach ($sourceFields as $sourceField) {
                foreach ($targetFields as $targetField) {
                    $distinctRepresentations[] = new TargetTableSourceAndField($tableName, $sourceField, $targetField);
                }
            }
        }

        return $distinctRepresentations;
    }

    /**
     * @param mixed $tableName
     * @param string $fieldName
     * @return array
     */
    protected function resolveFields(string $tableName, string $fieldName): array
    {
        if ($fieldName === '*') {
            return array_keys($GLOBALS['TCA'][$tableName]['columns']);
        }

        if (!isset($GLOBALS['TCA'][$tableName]['columns'][$fieldName])) {
            return [];
        }

        return [$fieldName];
    }

    public static function fromString(string $target): array
    {
        $targets = [];

        foreach (GeneralUtility::trimExplode(',', $target) as $stringRepresentation) {
            $targets[] = self::processItem($stringRepresentation);
        }

        return $targets;
    }

    private static function processItem(string $stringRepresentation): TargetTableSourceAndField
    {
        preg_match(
            '/^(?<tableName>[^.]+)\\.(?<sourceField>[^:]+):?(?<targetField>.+)?$/',
            $stringRepresentation,
            $matches,
            PREG_UNMATCHED_AS_NULL
        );

        ['tableName' => $tableName, 'sourceField' => $sourceField, 'targetField' => $targetField] = $matches;

        return new TargetTableSourceAndField($tableName, $sourceField, $targetField);
    }
}
