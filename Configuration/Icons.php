<?php

use Mabolek\Highlevel\Instruction\Implementation\AbstractImplementation;
use Mabolek\Highlevel\Instruction\Implementation\Facet\IconsFacet;
use Mabolek\Highlevel\Instruction\InstructionRegistry;

$icons = [];

/** @var AbstractImplementation&IconsFacet $instance **/
foreach ((new InstructionRegistry())->getInstructionsByClassOrInterface(IconsFacet::class) as $instance) {
    $icons = array_merge($icons, $instance->iconsFacet());
}

return $icons;
