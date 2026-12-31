<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Integration\InputFields;
use Mabolek\Highlevel\Value\FileResolver;
use TYPO3\CMS\Backend\Utility\BackendUtility;

/**
 * What the elements in a form need to know about their field.
 */
final readonly class FieldFormData
{
    private const LABELS = 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:button.';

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
     * @return array<string, string> What the JavaScript needs to ask for input, or nothing if the button has no fields
     */
    public function getInputAttributes(array $button): array
    {
        if ($button['fields'] === []) {
            return [];
        }

        return ['data-input' => json_encode([
            'title' => $GLOBALS['LANG']->sL($button['label']),
            'fields' => InputFields::describe($button['fields']),
            'cancel' => $GLOBALS['LANG']->sL(self::LABELS . 'cancel'),
            'start' => $GLOBALS['LANG']->sL(self::LABELS . 'start'),
        ], JSON_THROW_ON_ERROR)];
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
