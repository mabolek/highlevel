<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Implementation\Facet;

/**
 * Implementation facet to be executed in Configuration/TCA/Overrides.
 */
interface TcaOverridesFacet
{
    public function tcaOverridesFacet(): void;
}
