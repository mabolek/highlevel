<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\TargetRepresentation;

/**
 * Represents the target of an instruction.
 */
abstract readonly class AbstractTargetRepresentation implements \Stringable
{
    /**
     * Returns true if the target is distinct and not a wildcard or otherwise represents multiple possible targets.
     */
    abstract public function isDistinct(): bool;

    /**
     * Returns the target as an array of distinct representations.
     *
     * @return AbstractTargetRepresentation[]
     */
    abstract public function getDistinct(): array;

    /**
     * Returns a string parsable by self::fromString().
     *
     * @return string
     */
    abstract public function __toString(): string;

    /**
     * Parses a target string into an array of distinct representations.
     *
     * @return AbstractTargetRepresentation[]
     */
    abstract public static function fromString(string $target): array;
}
