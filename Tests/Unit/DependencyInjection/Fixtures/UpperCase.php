<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Value\ValueTransformer;

final readonly class UpperCase implements ValueTransformer
{
    public function __construct(
        private string $suffix = '',
    ) {
    }

    public function __invoke(string $value): string
    {
        return mb_strtoupper($value) . $this->suffix;
    }
}
