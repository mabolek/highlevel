<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Configuration;

use Mabolek\Highlevel\Instruction\CompositeTypeTrait;
use Mabolek\Highlevel\Instruction\TargetRepresentation\AbstractTargetRepresentation;

abstract class AbstractInstructionConfiguration
{
    use CompositeTypeTrait;



    /**
     * Cache for distinct targets.
     */
    private array $distinctTargets;

    /**
     * @param non-empty-string|non-empty-string[]|AbstractTargetRepresentation|AbstractTargetRepresentation[] $target
     */
    public function __construct(private readonly string|array|AbstractTargetRepresentation $target) {}

    /**
     * Returns the class name of the instruction this configuration belongs to.
     *
     * @return class-string<self>
     */
    abstract public function getInstructionClassName(): string;

    /**
     * @return class-string<AbstractTargetRepresentation>
     */
    abstract public function getTargetClassName(): string;

    /**
     * Returns true if this configuration has a distinctly defined target.
     */
    public function hasDistinctTarget(): bool
    {
        return $this->target instanceof AbstractTargetRepresentation && $this->target->isDistinct();
    }

    /**
     * Processes target wildcards and returns as many copies of this configuration as there are distinct targets.
     *
     * @return AbstractInstructionConfiguration[]
     */
    abstract public function getWithDistinctTargets(): array;

    /**
     * @return non-empty-string|non-empty-string[]|AbstractTargetRepresentation|AbstractTargetRepresentation[]
     */
    public function getTarget(): string|array|AbstractTargetRepresentation
    {
        return $this->target;
    }

    public function getDistinctTargets(): array
    {
        if (isset($this->distinctTargets)) {
            return $this->distinctTargets;
        }

        $distinctTargets = [];

        $targets = !is_array($this->target) ? [$this->target] : $this->target;

        foreach ($targets as $target) {
            $nonDistinctTargets = [];

            if ($target instanceof AbstractTargetRepresentation) {
                $nonDistinctTargets[] = $target;
            } elseif (is_string($target)) {
                $nonDistinctTargets = $this->getTargetClassName()::fromString($target);
            }

            foreach ($nonDistinctTargets as $nonDistinctTarget) {
                $distinctTargets = array_merge($distinctTargets, $nonDistinctTarget->getDistinct());
            }
        }

        $this->distinctTargets = $distinctTargets;

        return $distinctTargets;
    }
}
