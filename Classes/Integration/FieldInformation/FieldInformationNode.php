<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\Field\FieldFormData;
use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Renders the place for the text. The text itself is loaded afterwards, so a slow service does not delay the form.
 */
final class FieldInformationNode extends AbstractNode
{
    public function __construct(
        private readonly FieldInformationRegistry $registry,
        private readonly FieldFormData $formData,
    ) {
    }

    public function render(): array
    {
        $result = $this->initializeResultArray();
        $identifier = $this->data['renderData']['fieldInformationOptions']['identifier'] ?? '';
        $information = $this->registry->get($identifier);

        if ($information === null || !$this->formData->isForFile($this->data, $information['fileExtensions'])) {
            return $result;
        }

        $id = StringUtility::getUniqueId('highlevel-field-information-');
        $attributes = GeneralUtility::implodeAttributes([
            'id' => $id,
            'class' => 'form-text mb-1',
            'aria-live' => 'polite',
            ...$this->formData->getAttributes($identifier, $this->data),
        ], true, true);
        $label = htmlspecialchars($GLOBALS['LANG']->sL($information['label']));

        $result['html'] = '<div ' . $attributes . '>' . $label . ': <span>…</span></div>';
        $result['javaScriptModules'][] = JavaScriptModuleInstruction::create('@mabolek/highlevel/field-information.js')
            ->instance('#' . $id);

        return $result;
    }
}
