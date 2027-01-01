<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Value\ValueTransformer;

final readonly class WrongReturnType implements ValueTransformer
{
    public function __invoke(string $value): \DateTime
    {
        return new \DateTime($value);
    }
}
