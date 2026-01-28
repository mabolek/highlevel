<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Backend\Form;

use Mabolek\Highlevel\Instruction\Implementation\Facet\AbstractNodeRenderFacet;
use Mabolek\Highlevel\Instruction\IncompatibleInstructionException;
use Mabolek\Highlevel\Instruction\InstructionRegistry;
use Mabolek\Highlevel\Instruction\UnknownInstructionException;
use TYPO3\CMS\Backend\Form\AbstractNode;

class AbstractNodeRenderFacetImplementor extends AbstractNode
{
    /**
     * @return mixed[]
     */
    public function render(): array
    {
        $instructionRegistry = new InstructionRegistry();

        if (!$instructionRegistry->hasInstruction($this->data['renderType'])) {
            throw new UnknownInstructionException(
                'The instruction with identifier "' . $this->data['renderType'] . '" does not exist.',
                1769094820456
            );
        }

        $instruction = $instructionRegistry->getInstruction($this->data['renderType']);

        if (!($instruction instanceof AbstractNodeRenderFacet)) {
            throw new IncompatibleInstructionException(
                'The instruction does not implement the interface ' . AbstractNodeRenderFacet::class . '.',
                1769095076454
            );
        }

        return $instruction->abstractNodeRenderFacet($this->data);
    }
}
