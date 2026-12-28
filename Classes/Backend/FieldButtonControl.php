<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Backend;

use Mabolek\Highlevel\Registry\FieldButtonRegistry;
use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

final class FieldButtonControl extends AbstractNode
{
    public function __construct(
        private readonly FieldButtonRegistry $registry,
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
            ],
            'javaScriptModules' => [
                JavaScriptModuleInstruction::create('@mabolek/highlevel/field-button.js')->instance('#' . $id),
            ],
        ];
    }
}
