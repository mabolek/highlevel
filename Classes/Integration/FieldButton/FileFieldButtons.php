<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Integration\Field\FieldFormData;
use TYPO3\CMS\Backend\Form\Event\CustomFileControlsEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Fields with files do not render the "fieldControl" of their TCA configuration, but have an event instead.
 */
final readonly class FileFieldButtons
{
    public function __construct(
        private FieldButtonRegistry $registry,
        private FieldFormData $formData,
        private IconFactory $iconFactory,
    ) {
    }

    #[AsEventListener('highlevel/field-buttons/file-fields')]
    public function __invoke(CustomFileControlsEvent $event): void
    {
        $configuration = $event->getFieldConfig();

        if ($configuration['readOnly'] ?? false) {
            return;
        }

        foreach (array_keys($configuration[FieldButtonRegistry::TCA_KEY] ?? []) as $identifier) {
            $button = $this->registry->get((string)$identifier);

            if ($button !== null) {
                $this->addButton($event, (string)$identifier, $button);
            }
        }
    }

    private function addButton(CustomFileControlsEvent $event, string $identifier, array $button): void
    {
        $id = StringUtility::getUniqueId('highlevel-field-button-');
        $attributes = GeneralUtility::implodeAttributes([
            'type' => 'button',
            'class' => 'btn btn-default',
            'id' => $id,
            ...$this->formData->getAttributes($identifier, [
                'tableName' => $event->getTableName(),
                'fieldName' => $event->getFieldName(),
                'databaseRow' => $event->getDatabaseRow(),
                'parameterArray' => ['itemFormElName' => $event->getFormFieldName()],
            ]),
            ...$this->formData->getInputAttributes($button),
            'data-object-group' => $event->getFormFieldIdentifier() . '-sys_file_reference',
        ], true, true);
        $icon = $this->iconFactory->getIcon(
            str_starts_with($button['icon'], 'EXT:') ? $identifier : $button['icon'],
            IconSize::SMALL
        );

        $event->addControl(
            '<button ' . $attributes . '>' . $icon->render() . ' '
            . htmlspecialchars($GLOBALS['LANG']->sL($button['label'])) . '</button>',
            $identifier
        );

        $result = $event->getResultArray();
        $result['javaScriptModules'][] = JavaScriptModuleInstruction::create('@mabolek/highlevel/field-button.js')
            ->instance('#' . $id);
        $event->setResultArray($result);
    }
}
