<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Filter\FileExtensionFilter;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Fields with files, such as the images of a content element.
 */
final readonly class FileRelations
{
    public function __construct(
        private ConnectionPool $connectionPool,
    ) {
    }

    public static function isFileField(string $table, string $field): bool
    {
        return ($GLOBALS['TCA'][$table]['columns'][$field]['config']['type'] ?? '') === 'file';
    }

    /**
     * Whether the result of a button fits the field
     *
     * @param array $configuration TCA configuration of the field
     * @throws FieldException
     */
    public function check(array $configuration, string|File $result): void
    {
        $isFileField = ($configuration['type'] ?? '') === 'file';

        if ($isFileField !== $result instanceof File) {
            throw $isFileField
                ? new FieldException('This field needs a file, but got a text.', 1767267958)
                : new FieldException('This field needs a text, but got a file.', 1767267922);
        }

        if (!$result instanceof File) {
            return;
        }

        $filter = GeneralUtility::makeInstance(FileExtensionFilter::class);
        $filter->setAllowedFileExtensions($configuration['allowed'] ?? null);
        $filter->setDisallowedFileExtensions($configuration['disallowed'] ?? null);

        if (!$filter->isAllowed($result->getExtension())) {
            throw new FieldException(
                'The file "%s" was saved, but the field does not allow this type of file.',
                1767267923,
                [$result->getName()]
            );
        }
    }

    /**
     * @throws FieldException
     */
    public function checkNumber(array $configuration, int $numberOfFiles): void
    {
        $maximum = (int)($configuration['maxitems'] ?? 0);

        if ($maximum > 0 && $numberOfFiles >= $maximum) {
            throw new FieldException('The field cannot have more files.', 1767267924);
        }
    }

    /**
     * Adds the file after the existing ones.
     *
     * @throws FieldException
     */
    public function add(string $table, string $field, array $record, File $file): void
    {
        $uid = (int)$record['uid'];
        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([
            'sys_file_reference' => [
                'NEW1' => [
                    'uid_local' => $file->getUid(),
                    'pid' => $table === 'pages' ? $uid : (int)$record['pid'],
                    'sys_language_uid' => (int)($record[$languageField] ?? 0),
                ],
            ],
            $table => [
                $uid => [
                    $field => implode(',', [...$this->findReferences($table, $field, $record), 'NEW1']),
                ],
            ],
        ], []);
        $dataHandler->process_datamap();

        if ($dataHandler->errorLog !== []) {
            throw new FieldException(
                'The file "%s" was saved, but could not be added: %s',
                1767267925,
                [$file->getName(), implode(' ', $dataHandler->errorLog)]
            );
        }
    }

    /**
     * @return list<int>
     */
    private function findReferences(string $table, string $field, array $record): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $query->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new WorkspaceRestriction($GLOBALS['BE_USER']->workspace));

        return array_map(intval(...), $query
            ->select('uid')
            ->from('sys_file_reference')
            ->where(
                $query->expr()->eq(
                    'uid_foreign',
                    // In a workspace, the changed version of the record has its own references.
                    $query->createNamedParameter($record['_ORIG_uid'] ?? $record['uid'], Connection::PARAM_INT)
                ),
                $query->expr()->eq('tablenames', $query->createNamedParameter($table)),
                $query->expr()->eq('fieldname', $query->createNamedParameter($field))
            )
            ->orderBy('sorting_foreign')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchFirstColumn());
    }
}
