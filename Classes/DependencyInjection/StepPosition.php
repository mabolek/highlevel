<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

/**
 * Where in "!Steps" a value is used.
 */
final readonly class StepPosition
{
    /**
     * @param bool $isFirst Whether there is no step before it
     * @param list<string> $previousTypes What the previous result can be, see ValueType
     */
    public function __construct(
        public bool $isFirst,
        public array $previousTypes,
    ) {
    }
}
