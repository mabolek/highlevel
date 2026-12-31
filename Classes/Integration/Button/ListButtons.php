<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use TYPO3\CMS\Backend\RecordList\Event\ModifyRecordListRecordActionsEvent;
use TYPO3\CMS\Backend\Template\Components\ActionGroup;
use TYPO3\CMS\Backend\Template\Components\Buttons\GenericButton;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Filelist\Event\ProcessFileListActionsEvent;

/**
 * Adds buttons to the rows of the Media and the Records module, in front of the one for deleting.
 */
final readonly class ListButtons
{
    public function __construct(
        private AvailableButtons $availableButtons,
        private ButtonRegistry $registry,
        private ComponentFactory $componentFactory,
        private IconFactory $iconFactory,
        private PageRenderer $pageRenderer,
    ) {
    }

    #[AsEventListener('highlevel/buttons/file-list')]
    public function addToResource(ProcessFileListActionsEvent $event): void
    {
        $resource = $event->getResource();

        if (!$resource instanceof File && !$resource instanceof Folder) {
            return;
        }

        foreach ($this->availableButtons->findForResource($resource) as $identifier => $button) {
            $event->setAction(
                $this->createButton(
                    $identifier,
                    $button,
                    $button['tables'][0],
                    $resource->getCombinedIdentifier()
                ),
                $identifier,
                ActionGroup::primary,
                'delete'
            );
        }
    }

    #[AsEventListener('highlevel/buttons/record-list')]
    public function addToRecord(ModifyRecordListRecordActionsEvent $event): void
    {
        $table = $event->getRecord()->getMainType();
        $uid = (string)$event->getRecord()->getUid();
        $record = $event->getRecord()->getRawRecord()?->toArray() ?? [];
        $available = $this->availableButtons->findForRecord($table, $record);

        foreach ($this->registry->findByKind(RecordButton::class, $table) as $identifier => $button) {
            // Without a button, the list needs an empty space, so that the others stay below each other.
            $event->setAction(
                isset($available[$identifier]) ? $this->createButton($identifier, $button, $table, $uid) : null,
                $identifier,
                ActionGroup::primary,
                'delete'
            );
        }
    }

    private function createButton(string $identifier, array $button, string $table, string $target): GenericButton
    {
        $this->pageRenderer->loadJavaScriptModule('@mabolek/highlevel/button.js');

        return $this->componentFactory->createGenericButton()
            ->setLabel($GLOBALS['LANG']->sL($button['label']))
            ->setIcon($this->iconFactory->getIcon(
                RegisterButtonIcons::getIcon($identifier, $button['icon']),
                IconSize::SMALL
            ))
            ->setAttributes([
                'type' => 'button',
                'data-highlevel-button' => $identifier,
                'data-highlevel-table' => $table,
                'data-highlevel-target' => $target,
            ]);
    }
}
