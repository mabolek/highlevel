<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Value\FileResolver;
use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

final class FieldButtonControl extends AbstractNode
{
    private const LABELS = 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:confirm.';

    public function __construct(
        private readonly FieldButtonRegistry $registry,
        private readonly FileResolver $fileResolver,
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

        if (!$this->isForFile($button['fileExtensions'])) {
            return [];
        }

        $id = StringUtility::getUniqueId('highlevel-field-button-');

        return [
            'iconIdentifier' => str_starts_with($button['icon'], 'EXT:') ? $identifier : $button['icon'],
            'title' => $button['label'],
            'linkAttributes' => [
                'id' => $id,
                'data-button' => $identifier,
                'data-table' => $this->data['tableName'],
                'data-field' => $this->data['fieldName'],
                'data-uid' => (string)$this->data['databaseRow']['uid'],
                'data-element' => $this->data['parameterArray']['itemFormElName'],
                ...($button['confirm'] ? $this->getConfirmationAttributes() : []),
            ],
            'javaScriptModules' => [
                JavaScriptModuleInstruction::create('@mabolek/highlevel/field-button.js')->instance('#' . $id),
            ],
        ];
    }

    /**
     * @param list<string> $extensions
     */
    private function isForFile(array $extensions): bool
    {
        $table = $this->data['tableName'];
        $field = FileResolver::FIELDS[$table] ?? null;
        $uid = (int)$this->data['databaseRow']['uid'];

        if ($extensions === [] || $field === null || $uid === 0) {
            return true;
        }

        // The row in the form has a list instead of the UID of the file.
        return $this->fileResolver->hasExtension(
            $table,
            BackendUtility::getRecord($table, $uid, $field) ?? [],
            $extensions
        );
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
