<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

/**
 * There is nothing to do, and that is fine.
 */
final class StopQuietlyException extends StopException
{
    public function __construct()
    {
        parent::__construct('There is nothing to do.', 1767267944);
    }
}
