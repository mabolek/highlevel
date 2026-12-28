<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Configuration;

use Mabolek\Highlevel\Instruction\Callback\GenericStringToStringCallback;
use Mabolek\Highlevel\Instruction\Callback\GenericToStringCallback;
use Mabolek\Highlevel\Instruction\Implementation\FieldButtonImplementation;
use Mabolek\Highlevel\Instruction\TargetRepresentation\TargetTableSourceAndField;

class FieldButton extends AbstractInstructionConfiguration
{
    /**
     * @param string|string[]|\Closure|GenericToStringCallback|\Closure[]|GenericToStringCallback[]|TargetTableSourceAndField|TargetTableSourceAndField[] $target Table(s) to apply the button to.
     * @param string|\Closure|GenericToStringCallback $label The title for the button.
     * @param string|\Closure|GenericToStringCallback $icon Path to the icon file or icon identifier for the icon shown on the button.
     * @param callable-string|callable-string[]|\Closure|GenericStringToStringCallback $callback The callback function. Processes the supplied input value.
     */
    public function __construct(
        string|array|\Closure|GenericToStringCallback|TargetTableSourceAndField $target,
        protected readonly string|\Closure|GenericToStringCallback $label,
        protected readonly string|\Closure|GenericToStringCallback $icon,
        protected readonly string|array|\Closure|GenericStringToStringCallback $callback,
    ) {
        parent::__construct($target);
    }

    public function getInstructionClassName(): string
    {
        return FieldButtonImplementation::class;
    }

    public function getTargetClassName(): string
    {
        return TargetTableSourceAndField::class;
    }

    public function getWithDistinctTargets(): array
    {
        $withDistinctTargets = [];

        foreach ($this->getDistinctTargets() as $distinctTarget) {
            $withDistinctTargets[] = new self(
                target: $distinctTarget,
                label: $this->label,
                icon: $this->icon,
                callback: $this->callback,
            );
        }

        return $withDistinctTargets;
    }

    public function getCallback(): GenericStringToStringCallback|array|string|\Closure
    {
        return $this->callback;
    }

    public function getIcon(): \Closure|string|GenericToStringCallback
    {
        return $this->icon;
    }

    public function getLabel(): \Closure|string|GenericToStringCallback
    {
        return $this->label;
    }
}
