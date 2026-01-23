<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

use Mabolek\Highlevel\Instruction\Callback\GenericCallback;
use TYPO3\CMS\Core\Package\PackageInterface;

abstract class AbstractInstruction extends GenericCallback
{
    /**
     * A lowercase alphanumeric identifier of the instruction consisting of the extension key with underscores removed
     * and the instruction file name separated by an underscore. If both parts are the same, the identifier is only the
     * first part.
     */
    private string $identifier;

    /**
     * The extension/package the instruction belongs to.
     */
    private PackageInterface $package;

    public function setIdentifier(string $identifier): void
    {
        if (isset($this->identifier)) {
            throw new \UnexpectedValueException(
                'Identifier cannot be set twice.',
                1769096140387
            );
        }

        $this->identifier = (string)preg_replace('/[^a-z0-9_]/', '', strtolower($identifier));
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function setInstruction(AbstractInstruction $instruction): void
    {
        throw new InstructionRuntimeException(
            'Cannot set instruction on instruction',
            1767267757001
        );
    }

    public function getInstruction(): AbstractInstruction
    {
        return $this;
    }

    public function setPackage(PackageInterface $package): void
    {
        if (isset($this->package)) {
            throw new \UnexpectedValueException(
                'Package cannot be set twice.',
                1769096183829
            );
        }

        $this->package = $package;
    }

    public function getPackage(): PackageInterface
    {
        return $this->package;
    }
}
