<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

final readonly class WrongParameter
{
    public function __invoke(int $value): string
    {
        return (string)$value;
    }
}
