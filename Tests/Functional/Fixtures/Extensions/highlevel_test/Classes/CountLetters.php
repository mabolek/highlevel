<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\Button\RecordButton;

#[RecordButton('pages', 'Count Letters')]
#[RecordButton('tt_content', 'Count Letters')]
final readonly class CountLetters
{
    public function __invoke(FieldContext $context): int
    {
        return strlen((string)($context->getRecord()['title'] ?? $context->getRecord()['header']));
    }
}
