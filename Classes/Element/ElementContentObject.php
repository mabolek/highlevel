<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Element;

use Mabolek\Highlevel\Registry\ContentElementRegistry;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use TYPO3\CMS\Frontend\ContentObject\AbstractContentObject;

/**
 * TypoScript object HIGHLEVEL_ELEMENT. Renders like other content elements that use lib.contentElement, so the same
 * layouts, partials, and template overrides apply.
 */
#[AutoconfigureTag('frontend.contentobject', ['identifier' => 'HIGHLEVEL_ELEMENT'])]
final class ElementContentObject extends AbstractContentObject
{
    public function __construct(
        private readonly ContentElementRegistry $registry,
        private readonly ElementLoader $loader,
    ) {
    }

    public function render($conf = []): string
    {
        $contentType = $conf['element'];
        $element = $this->registry->get($contentType);
        $itemId = $this->loader->getItemId($contentType, $this->request);
        $typoScript = $this->request->getAttribute('frontend.typoscript')->getSetupArray();

        $conf = array_replace_recursive(
            $typoScript['lib.']['contentElement.'] ?? [],
            [
                // Between fluid_styled_content (0) and the path from its settings (10), which can override templates
                'templateRootPaths.' => ['5' => 'EXT:' . $element['extension'] . '/Resources/Private/ContentElements/'],
                'partialRootPaths.' => [
                    '4' => 'EXT:highlevel/Resources/Private/Partials/',
                    '5' => 'EXT:' . $element['extension'] . '/Resources/Private/ContentElements/Partials/',
                ],
            ],
            $conf,
            [
                'templateName' => $itemId === '' ? $element['template'] : $element['detail']['template'],
                'dataProcessing.' => [
                    '1767267847' => VariablesProcessor::class,
                    '1767267847.' => [
                        'variables' => $this->loader->load($contentType, $itemId, $this->request, $this->cObj),
                    ],
                ],
            ]
        );

        return $this->cObj->cObjGetSingle('FLUIDTEMPLATE', $conf);
    }
}
