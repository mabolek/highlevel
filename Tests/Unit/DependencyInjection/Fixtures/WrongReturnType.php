<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

final readonly class WrongReturnType
{
    public function __invoke(string $value): int
    {
        return (int)$value;
    }
}
