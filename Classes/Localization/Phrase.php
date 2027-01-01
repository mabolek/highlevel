<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Localization;

use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * A text that Highlevel shows to people. It is English in the code and the log, and translated on the screen.
 */
final readonly class Phrase implements \Stringable
{
    private const FILE = 'LLL:EXT:highlevel/Resources/Private/Language/locallang_errors.xlf:';

    /**
     * @param string $text In English. Has "%s" for each argument.
     * @param string $key In locallang_errors.xlf
     * @param list<string|int|self|\Throwable> $arguments
     */
    public function __construct(
        private string $text,
        private string $key,
        private array $arguments = [],
    ) {
    }

    public function __toString(): string
    {
        return $this->fillIn($this->text, static fn(string|int|self|\Throwable $argument): string => match (true) {
            $argument instanceof \Throwable => $argument->getMessage(),
            default => (string)$argument,
        });
    }

    /**
     * Falls back to English if there is no such label.
     */
    public function translate(LanguageService $languageService): string
    {
        $label = $languageService->sL(self::FILE . $this->key);

        return $this->fillIn(
            $label === '' ? $this->text : $label,
            static fn(string|int|self|\Throwable $argument): string => match (true) {
                $argument instanceof LocalizedException,
                $argument instanceof self => $argument->translate($languageService),
                $argument instanceof \Throwable => $argument->getMessage(),
                default => (string)$argument,
            }
        );
    }

    /**
     * @param \Closure(string|int|self|\Throwable): string $toText
     */
    private function fillIn(string $text, \Closure $toText): string
    {
        return $this->arguments === [] ? $text : vsprintf($text, array_map($toText, $this->arguments));
    }
}
