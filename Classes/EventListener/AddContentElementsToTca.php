<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\EventListener;

use Mabolek\Highlevel\Registry\ContentElementRegistry;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterTcaCompilationEvent;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Adds the content types with their input fields, which are stored in a FlexForm and need no database changes.
 */
final readonly class AddContentElementsToTca
{
    public function __construct(
        private ContentElementRegistry $registry,
    ) {
    }

    #[AsEventListener('highlevel/content-elements/tca')]
    public function __invoke(AfterTcaCompilationEvent $event): void
    {
        $tca = $event->getTca();

        foreach ($this->registry->all() as $contentType => $element) {
            $icon = str_starts_with($element['icon'], 'EXT:') ? 'highlevel-' . $contentType : $element['icon'];
            $fields = $this->createFields($element);

            $tca['tt_content']['columns']['CType']['config']['items'][] = [
                'label' => $element['label'],
                'value' => $contentType,
                'icon' => $icon,
                'group' => $element['group'],
                'description' => $element['description'],
            ];
            $tca['tt_content']['ctrl']['typeicon_classes'][$contentType] = $icon;
            $tca['tt_content']['types'][$contentType] = [
                'showitem' => '--palette--;;headers,' . ($fields === [] ? '' : 'pi_flexform,')
                    . '--div--;core.form.tabs:appearance,--palette--;;frames,--palette--;;appearanceLinks,'
                    . '--div--;core.form.tabs:categories,categories,--div--;core.form.tabs:extended',
            ];

            // Core adds these tabs to its own types while TCA is being built, which is over at this point.
            foreach (['language', 'access'] as $tab) {
                if (
                    isset($tca['tt_content']['palettes'][$tab])
                    && str_contains($tca['tt_content']['types']['text']['showitem'] ?? '', '--palette--;;' . $tab)
                ) {
                    $tca['tt_content']['types'][$contentType]['showitem']
                        .= ',--div--;core.form.tabs:' . $tab . ',--palette--;;' . $tab;
                }
            }

            if ($fields !== []) {
                $tca['tt_content']['types'][$contentType]['columnsOverrides']['pi_flexform'] = [
                    'label' => $element['label'],
                    'config' => [
                        'ds' => GeneralUtility::array2xml(
                            ['ROOT' => ['type' => 'array', 'el' => $fields]],
                            '',
                            0,
                            'T3DataStructure'
                        ),
                    ],
                ];
            }
        }

        $event->setTca($tca);
    }

    private function createFields(array $element): array
    {
        $fields = [];

        foreach ($element['fields'] as $name => $field) {
            $fields[$name] = [
                'label' => $field['label'],
                'description' => $field['description'] ?? '',
                'config' => array_diff_key($field, ['label' => true, 'description' => true]),
            ];
        }

        if ($element['detail'] !== []) {
            $fields['detailPage'] = [
                'label' => 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:detailPage',
                'description' => 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:detailPage.description',
                'config' => ['type' => 'group', 'allowed' => 'pages', 'maxitems' => 1, 'size' => 1],
            ];
        }

        return $fields;
    }
}
