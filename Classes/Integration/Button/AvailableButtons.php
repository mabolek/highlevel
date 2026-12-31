<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\File\FileWriter;
use Mabolek\Highlevel\Integration\Field\RecordAccess;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceInterface;

/**
 * Decides which buttons the editor sees, no matter whether they are in a list or in a context menu.
 */
final readonly class AvailableButtons
{
    public function __construct(
        private ButtonRegistry $registry,
        private ButtonRecords $records,
        private RecordAccess $access,
    ) {
    }

    /**
     * @return array<string, array> Identifier => configuration
     */
    public function findForResource(ResourceInterface $resource): array
    {
        return [...$this->findMediaButtons($resource), ...$this->findFolderButtons($resource)];
    }

    private function findFolderButtons(ResourceInterface $resource): array
    {
        return $resource instanceof Folder && FileWriter::isWritable($resource)
            ? $this->registry->findByKind(FolderButton::class, 'sys_file')
            : [];
    }

    private function findMediaButtons(ResourceInterface $resource): array
    {
        $buttons = $this->registry->findByKind(MediaButton::class, 'sys_file_metadata');

        return match (true) {
            $buttons === [] => [],
            $resource instanceof File => $this->filter(
                $buttons,
                'sys_file_metadata',
                $this->records->getMetadata($resource)
            ),
            // Looking for fitting files would take too long here. This happens when the button is clicked.
            $resource instanceof Folder && $resource->checkActionPermission('read') => array_filter(
                $buttons,
                fn(array $button): bool => $this->access->isFieldAllowed('sys_file_metadata', $button['field'])
            ),
            default => [],
        };
    }

    /**
     * @return array<string, array> Identifier => configuration
     */
    public function findForRecord(string $table, array $record): array
    {
        return $this->filter($this->registry->findByKind(RecordButton::class, $table), $table, $record);
    }

    private function filter(array $buttons, string $table, array $record): array
    {
        return array_filter(
            $buttons,
            fn(array $button): bool => $this->records->isAvailable($button, $table, $record)
        );
    }
}
