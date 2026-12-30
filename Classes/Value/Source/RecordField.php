<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Any field of the record that the integration belongs to, as it was last saved.
 */
#[YamlValue('RecordField')]
final readonly class RecordField implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private string $name,
    ) {
    }

    /**
     * @throws \RuntimeException
     */
    public function resolve(Context $context): string
    {
        $record = $context->getRecord();

        if ($record === []) {
            throw new \RuntimeException('Save the record before using this button.', 1767267877);
        }

        if (!array_key_exists($this->name, $record)) {
            throw new \RuntimeException(
                'Records in ' . $context->getTable() . ' have no field "' . $this->name . '".',
                1767267878
            );
        }

        return (string)$record[$this->name];
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
