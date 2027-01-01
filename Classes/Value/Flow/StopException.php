<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

/**
 * Ends the work on purpose. Nothing is changed, and it is not logged as an error.
 *
 * Your own classes can throw StopQuietlyException and StopWithErrorException too.
 */
abstract class StopException extends \RuntimeException
{
}
