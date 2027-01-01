<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use GuzzleHttp\Exception\TransferException;
use Mabolek\Highlevel\Integration\FieldButton\FieldButton;

/**
 * Throws exceptions whose message is not shown to editors as it is.
 */
#[FieldButton('tt_content.header', label: 'Broken')]
final readonly class Broken
{
    public function __invoke(string $value): string
    {
        throw match ($value) {
            'client' => new TransferException('Failed for https://service.example.com/?key=secret-key'),
            'label' => new \RuntimeException('LLL:EXT:highlevel_test/Resources/Private/Language/locallang.xlf:failed'),
            default => new \TypeError('Argument #1 must be of type string'),
        };
    }
}
