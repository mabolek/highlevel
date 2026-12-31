<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final readonly class RecordSchema
{
    public function __construct(
        private TcaSchemaFactory $schemaFactory,
    ) {
    }

    /**
     * The type of a record decides which fields it has and can change their configuration.
     *
     * @return array|null TCA configuration, or null if the record does not have the field
     */
    public function getFieldConfiguration(string $table, string $field, array $record): ?array
    {
        $schema = $this->schemaFactory->get($table);
        $type = BackendUtility::getTCAtypeValue($table, $record);

        if ($schema->hasSubSchema($type)) {
            $schema = $schema->getSubSchema($type);
        }

        return $schema->hasField($field) ? $schema->getField($field)->getConfiguration() : null;
    }
}
