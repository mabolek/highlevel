<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Localization\LocalizedException;

/**
 * The service answered, but not with JSON. This happens, for example, if it shows a maintenance page.
 */
final class InvalidResponseException extends LocalizedException
{
}
