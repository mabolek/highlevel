<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Localization\LocalizedException;

/**
 * There was no answer from the service. The message can be shown to editors: the reason is only in the TYPO3 log.
 */
final class ConnectionException extends LocalizedException
{
}
