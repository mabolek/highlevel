<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Creates a hash of a text.
 */
#[YamlValue('Hash')]
final readonly class Hash implements ValueTransformer
{
    /**
     * @param string $algorithm One of hash_algos()
     */
    public function __construct(
        private string $algorithm = 'sha256',
    ) {
    }

    public function __invoke(string $value): string
    {
        if (!in_array($this->algorithm, hash_algos(), true)) {
            throw new \RuntimeException('There is no hash algorithm "' . $this->algorithm . '".', 1767267888);
        }

        return hash($this->algorithm, $value);
    }
}
