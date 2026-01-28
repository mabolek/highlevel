<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Implementation\Facet;

/**
 * Implementation facet to be executed in ext_localconf.php.
 */
interface ExtLocalconfFacet
{
    public function extLocalconfFacet(): void;
}
