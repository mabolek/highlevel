<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Integration\FieldInformation\FieldInformation;

#[FieldInformation('tt_content.bodytext', label: 'Words')]
final readonly class WordCount
{
    public function __invoke(string $value): int
    {
        return (int)preg_match_all('/[\pL\pN]+/u', strip_tags($value));
    }
}
