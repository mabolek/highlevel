<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

/**
 * There was no answer from the service. The message can be shown to editors: the reason is only in the TYPO3 log.
 */
final class ConnectionException extends \RuntimeException
{
}
