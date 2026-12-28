<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Value\YamlObject;

#[FieldButton('tt_content.subheader', label: 'Shout')]
#[YamlObject('my:Shout')]
final readonly class Shout
{
    public function __construct(
        private int $exclamationMarks = 1,
    ) {}

    public function __invoke(string $value): string
    {
        return mb_strtoupper($value) . str_repeat('!', $this->exclamationMarks);
    }
}
