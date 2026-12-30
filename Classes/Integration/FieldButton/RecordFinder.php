<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Value\FileResolver;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * Finds the records in which an editor would see a button.
 */
final readonly class RecordFinder
{
    private const BATCH_SIZE = 100;
    private const FILE_NAME = 'highlevel_file_name';

    public function __construct(
        private ConnectionPool $connectionPool,
        private FieldButtonRegistry $registry,
        private TcaSchemaFactory $schemaFactory,
    ) {
    }

    /**
     * @param int|null $languageId Null for all languages
     * @param int $after Only records with a higher UID
     * @return iterable<array<string, mixed>> Records in the order of their UID
     */
    public function find(
        string $identifier,
        string $table,
        string $field,
        bool $onlyEmpty,
        ?int $languageId,
        int $after,
    ): iterable {
        do {
            $records = $this->createQuery($table, $field, $onlyEmpty, $languageId, $after)
                ->executeQuery()
                ->fetchAllAssociative();

            $isLastBatch = count($records) < self::BATCH_SIZE;

            foreach ($records as $record) {
                $after = (int)$record['uid'];
                $fileName = (string)($record[self::FILE_NAME] ?? '');
                unset($record[self::FILE_NAME]);

                if ($this->isButtonVisible($identifier, $table, $field, $record, $fileName)) {
                    yield $record;
                }
            }
        } while (!$isLastBatch);
    }

    private function createQuery(
        string $table,
        string $field,
        bool $onlyEmpty,
        ?int $languageId,
        int $after,
    ): QueryBuilder {
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $query->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new WorkspaceRestriction());
        $query
            ->select($table . '.*')
            ->from($table)
            ->where($query->expr()->gt($table . '.uid', $query->createNamedParameter($after, Connection::PARAM_INT)))
            ->orderBy($table . '.uid')
            ->setMaxResults(self::BATCH_SIZE);

        if ($onlyEmpty) {
            $query->andWhere($query->expr()->or(
                $query->expr()->isNull($table . '.' . $field),
                $query->expr()->eq($table . '.' . $field, $query->createNamedParameter(''))
            ));
        }

        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';

        if ($languageId !== null && $languageField !== '') {
            // The default language includes texts for all languages.
            $languageIds = $languageId === 0 ? [-1, 0] : [$languageId];
            $query->andWhere($query->expr()->in(
                $table . '.' . $languageField,
                $query->createNamedParameter($languageIds, Connection::PARAM_INT_ARRAY)
            ));
        }

        if (isset(FileResolver::FIELDS[$table])) {
            $query
                ->addSelect('file.name AS ' . self::FILE_NAME)
                ->join($table, 'sys_file', 'file', $query->expr()->eq(
                    'file.uid',
                    $query->quoteIdentifier($table . '.' . FileResolver::FIELDS[$table])
                ))
                ->andWhere($query->expr()->eq('file.missing', 0));
        }

        return $query;
    }

    /**
     * The type of a record decides which fields it has and can change their configuration.
     */
    private function isButtonVisible(
        string $identifier,
        string $table,
        string $field,
        array $record,
        string $fileName,
    ): bool {
        $extensions = $this->registry->get($identifier)['fileExtensions'] ?? [];
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileName !== '' && $extensions !== [] && !in_array($extension, $extensions, true)) {
            return false;
        }

        $schema = $this->schemaFactory->get($table);
        $type = BackendUtility::getTCAtypeValue($table, $record);

        if ($schema->hasSubSchema($type)) {
            $schema = $schema->getSubSchema($type);
        }

        if (!$schema->hasField($field)) {
            return false;
        }

        $configuration = $schema->getField($field)->getConfiguration();

        return isset($configuration['fieldControl'][$identifier])
            && !($configuration['readOnly'] ?? false)
            && !($configuration['enableRichtext'] ?? false);
    }
}
