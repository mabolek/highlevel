<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

/**
 * The service answered, but not with JSON. This happens, for example, if it shows a maintenance page.
 */
final class InvalidResponseException extends \RuntimeException
{
}
