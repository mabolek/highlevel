<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Implementation;

use Mabolek\Highlevel\Instruction\Callback\GenericCallback;
use Mabolek\Highlevel\Instruction\CompositeTypeTrait;
use Mabolek\Highlevel\Instruction\Configuration\AbstractInstructionConfiguration;
use Mabolek\Highlevel\Instruction\InstructionContext;
use TYPO3\CMS\Core\Package\PackageInterface;

abstract class AbstractImplementation extends GenericCallback
{
    use CompositeTypeTrait;

    /**
     * @param non-empty-lowercase-string $identifier
     * @param AbstractInstructionConfiguration $configuration
     * @param InstructionContext $context
     */
    public function __construct(
        private readonly string $identifier,
        private readonly AbstractInstructionConfiguration $configuration,
        private InstructionContext $context,
    ) {}

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getInstruction(): AbstractImplementation
    {
        return $this;
    }

    public function getConfiguration(): AbstractInstructionConfiguration
    {
        return $this->configuration;
    }

    public function getContext(): InstructionContext
    {
        return $this->context;
    }

    public function updateContext(InstructionContext $context): void
    {
        $this->context = $this->context->update($context);
    }
}
