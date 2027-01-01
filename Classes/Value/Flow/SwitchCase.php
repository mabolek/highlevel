<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Uses the case with the same name as a text. Only this case is loaded.
 */
#[YamlValue('Switch')]
final readonly class SwitchCase implements ValueProvider
{
    /**
     * @param array<array-key, mixed> $cases Text => value
     * @param mixed $default In YAML, it can be left out in Steps. The result of the previous step then stays as it is.
     */
    public function __construct(
        private mixed $value,
        private array $cases,
        private mixed $default,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        $name = ValueResolver::text($this->value, $context);

        return ValueResolver::resolve(
            array_key_exists($name, $this->cases) ? $this->cases[$name] : $this->default,
            $context
        );
    }
}
