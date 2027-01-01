<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Localization\LocalizedException;

/**
 * The service answered with an error. The exception code is the HTTP status code.
 */
final class HttpStatusException extends LocalizedException
{
}
