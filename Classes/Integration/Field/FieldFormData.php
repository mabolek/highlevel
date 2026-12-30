<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Value\FileResolver;
use TYPO3\CMS\Backend\Utility\BackendUtility;

/**
 * What the elements in a form need to know about their field.
 */
final readonly class FieldFormData
{
    public function __construct(
        private FileResolver $fileResolver,
    ) {
    }

    /**
     * @param array $data From FormEngine
     * @return array<string, string> What the JavaScript sends to FieldRequestHandler, and the name of the form element
     */
    public function getAttributes(string $identifier, array $data): array
    {
        return [
            'data-identifier' => $identifier,
            'data-table' => $data['tableName'],
            'data-field' => $data['fieldName'],
            'data-uid' => (string)$data['databaseRow']['uid'],
            'data-element' => $data['parameterArray']['itemFormElName'],
        ];
    }

    /**
     * @param array $data From FormEngine
     * @param list<string> $extensions
     */
    public function isForFile(array $data, array $extensions): bool
    {
        $table = $data['tableName'];
        $field = FileResolver::FIELDS[$table] ?? null;
        $uid = (int)$data['databaseRow']['uid'];

        if ($extensions === [] || $field === null || $uid === 0) {
            return true;
        }

        // The row in the form has a list instead of the UID of the file.
        return $this->fileResolver->hasExtension(
            $table,
            BackendUtility::getRecord($table, $uid, $field) ?? [],
            $extensions
        );
    }
}
