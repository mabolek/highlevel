<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Integration\FieldInformation\FieldInformation;

#[FieldInformation('tt_content.header', label: 'Words & More')]
#[FieldInformation('pages.title', label: 'Words')]
final readonly class WordCount
{
    public function __invoke(string $value): int
    {
        return str_word_count($value);
    }
}
