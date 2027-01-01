<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Value\ValueTransformer;

final readonly class WrongParameter implements ValueTransformer
{
    public function __invoke(int $value): string
    {
        return (string)$value;
    }
}
