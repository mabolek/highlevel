<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;

/**
 * A list or an object that contains values, for places that need one value
 */
final readonly class Structure implements ValueProvider
{
    public function __construct(
        private array $content,
    ) {
    }

    public function resolve(Context $context): array
    {
        return ValueResolver::resolveAll($this->content, $context);
    }
}
