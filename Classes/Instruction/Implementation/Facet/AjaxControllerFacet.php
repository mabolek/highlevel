<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Implementation\Facet;

/**
 * Implementation facet to be executed in AjaxController.
 */
interface AjaxControllerFacet
{
    /**
     * Receives data from JSON and returns an array of JSON responses.
     *
     * @param array<int|string, mixed> $data
     * @return array<int|string, mixed>
     */
    public function ajaxControllerFacet(array $data): array;
}
