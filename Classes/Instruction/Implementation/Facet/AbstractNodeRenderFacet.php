<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Implementation\Facet;

interface AbstractNodeRenderFacet
{
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function abstractNodeRenderFacet(array $data): array;
}
