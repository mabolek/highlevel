<?php

use Mabolek\Highlevel\Instruction\Implementation\AbstractImplementation;
use Mabolek\Highlevel\Instruction\Implementation\Facet\ExtLocalconfFacet;
use Mabolek\Highlevel\Instruction\InstructionLoader;
use Mabolek\Highlevel\Instruction\InstructionRegistry;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

(static function ():void {
    (new InstructionLoader(GeneralUtility::makeInstance(PackageManager::class)))->load();

    $instructionRegistry = (new InstructionRegistry());

    /** @var AbstractImplementation&ExtLocalconfFacet $instance **/
    foreach ($instructionRegistry->getInstructionsByClassOrInterface(ExtLocalconfFacet::class) as $instance) {
        $instance->extLocalconfFacet();
    }
})();
