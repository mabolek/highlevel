<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

#[FieldButton('tt_content.header', label: 'Shout')]
#[YamlValue('test:Shout')]
final readonly class Shout implements ValueTransformer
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
