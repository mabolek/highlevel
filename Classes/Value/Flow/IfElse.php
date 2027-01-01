<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Uses the value of the first condition that is true. Only the conditions up to this one and its value are loaded.
 */
#[YamlValue('If')]
final readonly class IfElse implements ValueProvider
{
    /**
     * @param mixed $else In YAML, it can be left out in Steps. The result of the previous step then stays as it is.
     * @param list<array{condition: mixed, then: mixed}> $elseIf
     */
    public function __construct(
        private mixed $condition,
        private mixed $then,
        private mixed $else,
        private array $elseIf = [],
    ) {
    }

    public function resolve(Context $context): mixed
    {
        foreach ([['condition' => $this->condition, 'then' => $this->then], ...$this->elseIf] as $branch) {
            if (ValueResolver::isTrue($branch['condition'], $context)) {
                return ValueResolver::resolve($branch['then'], $context);
            }
        }

        return ValueResolver::resolve($this->else, $context);
    }
}
