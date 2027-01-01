<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Localization\Label;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterFlexFormDataStructureParsedEvent;

/**
 * TYPO3 translates the labels of input fields, but not what is in them when an editor creates a content element.
 */
final readonly class TranslateDefaults
{
    public function __construct(
        private ContentElementRegistry $registry,
    ) {
    }

    #[AsEventListener('highlevel/content-elements/translate-defaults')]
    public function __invoke(AfterFlexFormDataStructureParsedEvent $event): void
    {
        $identifier = $event->getIdentifier();

        // On a website, nothing is created.
        if (
            !isset($GLOBALS['LANG'], $this->registry->all()[$identifier['dataStructureKey'] ?? ''])
            || ($identifier['tableName'] ?? '') !== 'tt_content'
        ) {
            return;
        }

        $dataStructure = $event->getDataStructure();

        foreach ($dataStructure['sheets'] ?? [] as $sheet => $configuration) {
            foreach ($configuration['ROOT']['el'] ?? [] as $name => $field) {
                $default = $field['config']['default'] ?? '';

                if (Label::isLabel($default)) {
                    $dataStructure['sheets'][$sheet]['ROOT']['el'][$name]['config']['default']
                        = $GLOBALS['LANG']->sL($default);
                }
            }
        }

        $event->setDataStructure($dataStructure);
    }
}
