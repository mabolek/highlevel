<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Creates a hash of a text.
 */
#[YamlValue('Hash')]
final readonly class Hash extends TextTransform
{
    /**
     * @param string $algorithm One of hash_algos()
     */
    public function __construct(
        string|ValueProvider $value,
        private string $algorithm = 'sha256',
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        if (!in_array($this->algorithm, hash_algos(), true)) {
            throw new \RuntimeException('There is no hash algorithm "' . $this->algorithm . '".', 1767267888);
        }

        return hash($this->algorithm, $value);
    }
}
