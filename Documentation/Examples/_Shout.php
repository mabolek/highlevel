<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

#[FieldButton('tt_content.subheader', label: 'Shout')]
#[YamlValue('my:Shout')]
final readonly class Shout implements ValueTransformer
{
    public function __construct(
        private int $exclamationMarks = 1,
    ) {}

    public function __invoke(string $value): string
    {
        return mb_strtoupper($value) . str_repeat('!', $this->exclamationMarks);
    }
}
