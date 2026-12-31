<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use TYPO3\CMS\Backend\ContextMenu\ItemProviders\AbstractProvider;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Adds the buttons to the context menus of files, folders, pages, and all other records.
 */
final class MenuItems extends AbstractProvider
{
    public function __construct(
        private readonly AvailableButtons $availableButtons,
        private readonly ButtonRegistry $registry,
        private readonly ResourceFactory $resourceFactory,
    ) {
        parent::__construct();
    }

    /**
     * Lower than the providers of the core, so that these items come last
     */
    public function getPriority(): int
    {
        return 50;
    }

    public function canHandle(): bool
    {
        return $this->table === 'sys_file'
            || $this->registry->findByKind(RecordButton::class, $this->table) !== [];
    }

    public function addItems(array $items): array
    {
        // Administrators can remove items with options.contextMenu.table.[table].disableItems in user TSconfig.
        $this->initDisabledItems();

        $buttons = $this->table === 'sys_file' ? $this->findForResource() : $this->availableButtons->findForRecord(
            $this->table,
            BackendUtility::getRecordWSOL($this->table, (int)$this->identifier) ?? []
        );
        $configuration = [];

        foreach (array_diff_key($buttons, array_flip($this->disabledItems)) as $identifier => $button) {
            $configuration[$identifier] = [
                'label' => $button['label'],
                'iconIdentifier' => RegisterButtonIcons::getIcon($identifier, $button['icon']),
                'callbackAction' => 'useMenuItem',
            ];
        }

        return $configuration === []
            ? $items
            : $items + $this->prepareItems(['highlevelDivider' => ['type' => 'divider'], ...$configuration]);
    }

    protected function getAdditionalAttributes(string $itemName): array
    {
        return [
            'data-callback-module' => '@mabolek/highlevel/button',
            'data-identifier' => $itemName,
            // For files and folders, the context menu has a different table.
            'data-button-table' => $this->table === 'sys_file'
                ? $this->registry->get($itemName)['tables'][0] ?? ''
                : $this->table,
        ];
    }

    private function findForResource(): array
    {
        try {
            return $this->availableButtons->findForResource(
                $this->resourceFactory->retrieveFileOrFolderObject($this->identifier)
            );
        } catch (ResourceException) {
            return [];
        }
    }
}
