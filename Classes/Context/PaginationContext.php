<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

/**
 * For integrations that show a list on several pages. Makes "!PageNumber", "!PageOffset", and "!ItemsPerPage" work.
 */
interface PaginationContext
{
    /**
     * @return int Starts with 1
     */
    public function getPageNumber(): int;

    /**
     * @return int 0 without pagination
     */
    public function getItemsPerPage(): int;
}
