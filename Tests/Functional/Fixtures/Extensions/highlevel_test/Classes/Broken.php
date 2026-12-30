<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use GuzzleHttp\Exception\TransferException;
use Mabolek\Highlevel\Integration\FieldButton\FieldButton;

/**
 * Throws the exceptions that must not be shown to editors.
 */
#[FieldButton('tt_content.header', label: 'Broken')]
final readonly class Broken
{
    public function __invoke(string $value): string
    {
        throw $value === 'client'
            ? new TransferException('Failed for https://service.example.com/?key=secret-key')
            : new \TypeError('Argument #1 must be of type string');
    }
}
