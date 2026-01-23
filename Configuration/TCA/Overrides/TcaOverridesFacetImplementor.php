<?php

use Mabolek\Highlevel\Instruction\AbstractInstruction;
use Mabolek\Highlevel\Instruction\ImplementationFacet\TcaOverridesFacet;
use Mabolek\Highlevel\Instruction\InstructionRegistry;

(static function (): void {
    /** @var AbstractInstruction&TcaOverridesFacet $instance **/
    foreach ((new InstructionRegistry())->getInstructionsByClassOrInterface(TcaOverridesFacet::class) as $instance) {
        $instance->tcaOverridesFacet();
    }
})();
