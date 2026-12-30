<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Transform\Option\LetterCase;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Changes uppercase and lowercase letters. HTML tags stay as they are.
 */
#[YamlValue('ChangeCase')]
final readonly class ChangeCase extends TextTransform
{
    public function __construct(
        string|ValueProvider $value,
        private LetterCase $to,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        // The parts with an odd number are the tags.
        $parts = (array)preg_split('/(<[a-z\/!][^>]*>)/i', $value, flags: PREG_SPLIT_DELIM_CAPTURE);

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $parts[$index] = $this->convert((string)$part);
            }
        }

        return implode('', $parts);
    }

    private function convert(string $text): string
    {
        $firstLetter = mb_substr($text, 0, 1);
        $otherLetters = mb_substr($text, 1);

        return match ($this->to) {
            LetterCase::Upper => mb_strtoupper($text),
            LetterCase::Lower => mb_strtolower($text),
            LetterCase::Capitalize => mb_convert_case($text, MB_CASE_TITLE),
            LetterCase::UpperFirst => mb_strtoupper($firstLetter) . $otherLetters,
            LetterCase::LowerFirst => mb_strtolower($firstLetter) . $otherLetters,
            LetterCase::UpperCamelCase => GeneralUtility::underscoredToUpperCamelCase($text),
            LetterCase::LowerCamelCase => GeneralUtility::underscoredToLowerCamelCase($text),
        };
    }
}
