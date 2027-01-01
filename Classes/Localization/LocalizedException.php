<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Localization;

use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * Something went wrong, and the message explains it to people in their own language. The log has the English one.
 */
class LocalizedException extends \RuntimeException
{
    private readonly Phrase $phrase;

    /**
     * @param string|Phrase $message If it is a text, the key of the label is "error." and the code
     * @param list<string|int|Phrase|\Throwable> $arguments One for each "%s" in the text
     */
    public function __construct(
        string|Phrase $message,
        int $code,
        array $arguments = [],
        ?\Throwable $previous = null,
    ) {
        $this->phrase = is_string($message) ? new Phrase($message, 'error.' . $code, $arguments) : $message;

        parent::__construct((string)$this->phrase, $code, $previous);
    }

    public function translate(LanguageService $languageService): string
    {
        return $this->phrase->translate($languageService);
    }
}
