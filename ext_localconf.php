<?php

defined('TYPO3') or die();

// The backend and other options can be changed in the system configuration, as for any other cache.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['highlevel'] ??= [];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['highlevel']['groups'] ??= ['pages'];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1767267757] = [
    'nodeName' => 'highlevelFieldButton',
    'priority' => 40,
    'class' => \Mabolek\Highlevel\Integration\FieldButton\FieldButtonControl::class,
];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1767267758] = [
    'nodeName' => 'highlevelFieldInformation',
    'priority' => 40,
    'class' => \Mabolek\Highlevel\Integration\FieldInformation\FieldInformationNode::class,
];

(static function (): void {
    $container = \TYPO3\CMS\Core\Utility\GeneralUtility::getContainer();

    // In classic mode, this file is also loaded while the extension is being activated, before its services exist.
    if (!$container->has(\Mabolek\Highlevel\Integration\ContentElement\ContentElementRegistry::class)) {
        return;
    }

    foreach (array_keys($container->get(\Mabolek\Highlevel\Integration\ContentElement\ContentElementRegistry::class)->all()) as $contentType) {
        \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTypoScriptSetup(
            'tt_content.' . $contentType . ' = HIGHLEVEL_ELEMENT' . LF . 'tt_content.' . $contentType . '.element = ' . $contentType
        );
    }
})();
