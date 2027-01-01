<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Localization\LocalizedException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Finds the file behind a metadata or reference record.
 */
final readonly class FileResolver
{
    /** Table => field with the UID of the file */
    public const FIELDS = ['sys_file_metadata' => 'file', 'sys_file_reference' => 'uid_local'];

    public function __construct(
        private ResourceFactory $resourceFactory,
    ) {
    }

    /**
     * @throws \LogicException
     * @throws LocalizedException
     */
    public function resolve(Context $context): File
    {
        $field = self::FIELDS[$context->getTable()] ?? throw new \LogicException(
            'No file can be resolved from ' . $context->getTable() . '.',
            1767267805
        );
        $fileUid = (int)($context->getRecord()[$field] ?? 0);

        if ($fileUid === 0) {
            throw new LocalizedException('Save the record first.', 1767267806);
        }

        $file = $this->resourceFactory->getFileObject($fileUid);

        if (!$file->checkActionPermission('read')) {
            throw new LocalizedException('You do not have access to this file.', 1767267807);
        }

        // Otherwise, a service would be asked about an empty file.
        if (!$file->exists()) {
            throw new LocalizedException('The file does not exist anymore.', 1767267907);
        }

        return $file;
    }

    /**
     * Whether the file behind a record has one of the extensions. Records without a file always match.
     *
     * @param list<string> $extensions In lowercase. All files match if it is empty.
     */
    public function hasExtension(string $table, array $record, array $extensions): bool
    {
        $fileUid = (int)($record[self::FIELDS[$table] ?? ''] ?? 0);

        return $extensions === []
            || $fileUid === 0
            || in_array($this->resourceFactory->getFileObject($fileUid)->getExtension(), $extensions, true);
    }
}
