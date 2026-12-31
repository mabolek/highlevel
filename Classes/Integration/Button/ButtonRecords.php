<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\File\FileWriter;
use Mabolek\Highlevel\Integration\Field\RecordAccess;
use Mabolek\Highlevel\Integration\Field\RecordSchema;
use Mabolek\Highlevel\Value\FileResolver;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
 * Finds the records that a button is used for when an editor clicks something.
 */
final readonly class ButtonRecords
{
    public function __construct(
        private ConnectionPool $connectionPool,
        private ResourceFactory $resourceFactory,
        private FileResolver $fileResolver,
        private RecordAccess $access,
        private RecordSchema $schema,
    ) {
    }

    /**
     * @param string $target The UID of a record, or the combined identifier of a file or folder
     * @return iterable<array<string, mixed>> Only records for which the button can be used
     */
    public function find(array $button, string $table, string $target): iterable
    {
        $records = match (true) {
            // Used once for the folder itself
            $button['kind'] === FolderButton::class => [],
            $button['kind'] === MediaButton::class => $this->findMetadata($target, $button['recursive']),
            $table === 'pages' => $this->findPages((int)$target, $button['recursive']),
            default => $this->findRecord($table, (int)$target),
        };

        foreach ($records as $record) {
            if ($this->isAvailable($button, $table, $record)) {
                yield $record;
            }
        }
    }

    /**
     * @throws AccessDeniedException If the editor cannot add files to the folder
     */
    public function findFolder(string $identifier): Folder
    {
        $folder = $this->resourceFactory->getFolderObjectFromCombinedIdentifier($identifier);

        return FileWriter::isWritable($folder)
            ? $folder
            : throw new AccessDeniedException('Access denied.', 1767267927);
    }

    /**
     * Whether the record fits the button and the editor can change it
     */
    public function isAvailable(array $button, string $table, array $record): bool
    {
        if ($record === [] || !in_array($table, $button['tables'], true)) {
            return false;
        }

        $configuration = $button['field'] === ''
            ? []
            : $this->schema->getFieldConfiguration($table, $button['field'], $record);

        return $configuration !== null
            && !($configuration['readOnly'] ?? false)
            && (($configuration['type'] ?? '') !== 'file' || $this->access->isFieldAllowed('sys_file_reference', ''))
            && $this->fileResolver->hasExtension($table, $record, $button['fileExtensions'])
            && $this->access->isAllowed($table, $button['field'], $record);
    }

    /**
     * @return array<string, mixed> The whole record. The metadata in the file object can be incomplete, for example if
     *     the file was just added to the index.
     */
    public function getMetadata(File $file): array
    {
        $uid = (int)($file->getMetaData()->get()['uid'] ?? 0);

        return $uid > 0 ? BackendUtility::getRecordWSOL('sys_file_metadata', $uid) ?? [] : [];
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    private function findRecord(string $table, int $uid): iterable
    {
        $record = BackendUtility::getRecordWSOL($table, $uid);

        if (is_array($record)) {
            yield $record;
        }
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    private function findMetadata(string $identifier, bool $recursive): iterable
    {
        $resource = $this->resourceFactory->retrieveFileOrFolderObject($identifier);
        // For a folder, this also adds files to the index that TYPO3 has not seen yet.
        $files = $resource instanceof Folder ? $resource->getFiles(recursive: $recursive) : [$resource];

        foreach ($files as $file) {
            if ($file instanceof File) {
                yield $this->getMetadata($file);
            }
        }
    }

    /**
     * @return iterable<array<string, mixed>> The page, followed by its subpages one level after the other
     */
    private function findPages(int $uid, bool $recursive): iterable
    {
        yield from $this->findRecord('pages', $uid);

        $parents = $recursive ? [$uid] : [];

        while ($parents !== []) {
            $parents = $this->findSubpages($parents);

            foreach ($parents as $page) {
                yield from $this->findRecord('pages', $page);
            }
        }
    }

    /**
     * @param non-empty-list<int> $parents
     * @return list<int> Pages in the default language that the editor can see
     */
    private function findSubpages(array $parents): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('pages');
        $query->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new WorkspaceRestriction($this->getUser()->workspace));

        return array_map(intval(...), $query
            ->select('uid')
            ->from('pages')
            ->where(
                $query->expr()->in('pid', $query->createNamedParameter($parents, Connection::PARAM_INT_ARRAY)),
                $query->expr()->eq('sys_language_uid', 0),
                $this->getUser()->getPagePermsClause(Permission::PAGE_SHOW)
            )
            ->orderBy('sorting')
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchFirstColumn());
    }

    private function getUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
