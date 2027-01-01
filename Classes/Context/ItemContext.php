<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

/**
 * For integrations that can show a single item of a list. Makes "!ItemId" work.
 */
interface ItemContext
{
    /**
     * @return string Empty if no item was asked for
     */
    public function getItemId(): string;
}
