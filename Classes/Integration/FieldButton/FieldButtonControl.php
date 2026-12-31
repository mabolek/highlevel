<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Integration\Field\FieldFormData;
use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

final class FieldButtonControl extends AbstractNode
{
    private const LABELS = 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:confirm.';

    public function __construct(
        private readonly FieldButtonRegistry $registry,
        private readonly FieldFormData $formData,
    ) {
    }

    public function render(): array
    {
        $identifier = $this->data['renderData']['fieldControlOptions']['identifier'] ?? '';
        $button = $this->registry->get($identifier);

        $config = $this->data['parameterArray']['fieldConf']['config'];

        // Checked here as well as in FieldTargets, because record types can override the TCA of a column.
        if ($button === null || ($config['readOnly'] ?? false) || ($config['enableRichtext'] ?? false)) {
            return [];
        }

        if (!$this->formData->isForFile($this->data, $button['fileExtensions'])) {
            return [];
        }

        $id = StringUtility::getUniqueId('highlevel-field-button-');

        return [
            'iconIdentifier' => str_starts_with($button['icon'], 'EXT:') ? $identifier : $button['icon'],
            'title' => $button['label'],
            'linkAttributes' => [
                'id' => $id,
                ...$this->formData->getAttributes($identifier, $this->data),
                ...($button['confirm'] ? $this->getConfirmationAttributes() : []),
                ...$this->formData->getInputAttributes($button),
            ],
            'javaScriptModules' => [
                JavaScriptModuleInstruction::create('@mabolek/highlevel/field-button.js')->instance('#' . $id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getConfirmationAttributes(): array
    {
        $languageService = $GLOBALS['LANG'];

        return [
            'data-confirm' => $languageService->sL(self::LABELS . 'title'),
            'data-confirm-current' => $languageService->sL(self::LABELS . 'current'),
            'data-confirm-new' => $languageService->sL(self::LABELS . 'new'),
            'data-confirm-keep' => $languageService->sL(self::LABELS . 'keep'),
            'data-confirm-replace' => $languageService->sL(self::LABELS . 'replace'),
        ];
    }
}
