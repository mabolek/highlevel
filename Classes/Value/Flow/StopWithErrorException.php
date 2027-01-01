<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

/**
 * Something is not as it should be, and the message explains it to people.
 */
final class StopWithErrorException extends StopException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 1767267945);
    }
}
