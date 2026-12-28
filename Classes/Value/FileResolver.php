<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Finds the file behind a metadata or reference record.
 */
final readonly class FileResolver
{
    public function __construct(
        private ResourceFactory $resourceFactory,
    ) {
    }

    public function resolve(Context $context): File
    {
        $fileUid = (int)match ($context->getTable()) {
            'sys_file_metadata' => $context->getRecord()['file'] ?? 0,
            'sys_file_reference' => $context->getRecord()['uid_local'] ?? 0,
            default => throw new \LogicException(
                'No file can be resolved from ' . $context->getTable() . '.',
                1767267805
            ),
        };

        if ($fileUid === 0) {
            throw new \RuntimeException('Save the record before using this button.', 1767267806);
        }

        $file = $this->resourceFactory->getFileObject($fileUid);

        if (!$file->checkActionPermission('read')) {
            throw new \RuntimeException('You do not have access to this file.', 1767267807);
        }

        return $file;
    }
}
