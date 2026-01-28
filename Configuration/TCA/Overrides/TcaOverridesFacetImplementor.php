<?php

use Mabolek\Highlevel\Instruction\Implementation\AbstractImplementation;
use Mabolek\Highlevel\Instruction\Implementation\Facet\TcaOverridesFacet;
use Mabolek\Highlevel\Instruction\InstructionRegistry;

(static function (): void {
    /** @var AbstractImplementation&TcaOverridesFacet $instance **/
    foreach ((new InstructionRegistry())->getInstructionsByClassOrInterface(TcaOverridesFacet::class) as $instance) {
        $instance->tcaOverridesFacet();
    }
})();
