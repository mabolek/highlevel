<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Value\YamlObject;

#[FieldButton('tt_content.header', label: 'Shout')]
#[YamlObject('test:Shout')]
final readonly class Shout
{
    public function __construct(
        private string $suffix = '!',
    ) {
    }

    public function __invoke(string $value): string
    {
        return mb_strtoupper($value) . $this->suffix;
    }
}
