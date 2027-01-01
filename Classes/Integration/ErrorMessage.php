<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Localization\Phrase;
use Psr\Http\Client\ClientExceptionInterface;
use TYPO3\CMS\Core\Localization\LanguageService;

final class ErrorMessage
{
    /**
     * Only messages that were written for people. Those of HTTP clients contain the address, which can include a key,
     * and errors in the code mean nothing to an editor.
     */
    public static function from(\Throwable $exception, LanguageService $languageService): string
    {
        if ($exception instanceof LocalizedException) {
            return $exception->translate($languageService);
        }

        if ($exception instanceof \Error || $exception instanceof ClientExceptionInterface) {
            return (new Phrase('Something went wrong. The reason is in the TYPO3 log.', 'error.unknown'))
                ->translate($languageService);
        }

        $message = $exception->getMessage();

        return Label::isLabel($message) ? $languageService->sL($message) : $message;
    }
}
