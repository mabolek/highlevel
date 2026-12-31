<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
 * Whether the editor can change a record. DataHandler checks this again before it saves something, but that is too
 * late: by then, the text has already been sent to a service.
 */
final readonly class RecordAccess
{
    public function __construct(
        private ResourceFactory $resourceFactory,
        private TcaSchemaFactory $schemaFactory,
    ) {
    }

    /**
     * @param string $field Empty if no field is changed
     * @param array $record The saved row, or an empty array for new records
     */
    public function isAllowed(string $table, string $field, array $record): bool
    {
        return $this->isFieldAllowed($table, $field)
            && ($record === [] || $this->isRecordAllowed($this->getUser(), $table, $record));
    }

    /**
     * Whether the editor can change the field at all, no matter in which record
     */
    public function isFieldAllowed(string $table, string $field): bool
    {
        $isExcluded = (bool)($GLOBALS['TCA'][$table]['columns'][$field]['exclude'] ?? false);

        return $this->getUser()->check('tables_modify', $table)
            && (!$isExcluded || $this->getUser()->check('non_exclude_fields', $table . ':' . $field));
    }

    private function isRecordAllowed(BackendUserAuthentication $user, string $table, array $record): bool
    {
        if (!$user->checkRecordEditAccess($table, $record)->isAllowed) {
            return false;
        }

        if ($table === 'pages') {
            // For a translation, the core also checks the permissions of the original page.
            return $this->hasPageAccess($user, (int)$record['uid'], Permission::PAGE_EDIT);
        }

        if ((int)$record['pid'] > 0) {
            return $this->hasPageAccess($user, (int)$record['pid'], Permission::CONTENT_EDIT);
        }

        if ($table === 'sys_file_metadata') {
            return $this->resourceFactory->getFileObject((int)$record['file'])->checkActionPermission('editMeta');
        }

        return $user->isAdmin() || $this->schemaFactory
            ->get($table)
            ->getCapability(TcaSchemaCapability::RestrictionRootLevel)
            ->shallIgnoreRootLevelRestriction();
    }

    private function hasPageAccess(BackendUserAuthentication $user, int $pageId, int $permission): bool
    {
        return BackendUtility::readPageAccess($pageId, $user->getPagePermsClause($permission)) !== false;
    }

    private function getUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
