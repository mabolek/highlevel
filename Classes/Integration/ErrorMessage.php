<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

use Psr\Http\Client\ClientExceptionInterface;

final class ErrorMessage
{
    /**
     * Only messages that were written for people. Those of HTTP clients contain the address, which can include a key,
     * and errors in the code mean nothing to an editor.
     */
    public static function from(\Throwable $exception): string
    {
        return $exception instanceof \Error || $exception instanceof ClientExceptionInterface
            ? 'Something went wrong. The reason is in the TYPO3 log.'
            : $exception->getMessage();
    }
}
