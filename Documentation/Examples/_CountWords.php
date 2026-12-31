<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\Button\RecordButton;

#[RecordButton('pages', 'Count Words in Description')]
final readonly class CountWords
{
    public function __invoke(FieldContext $context): int
    {
        return str_word_count((string)$context->getRecord()['description']);
    }
}
