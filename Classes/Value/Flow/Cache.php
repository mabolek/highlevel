<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Cache\DataCache;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlObject;

/**
 * Remembers another value, so that the work behind it is skipped until the lifetime is over.
 *
 * As a step of its own in Steps, it remembers the result of all steps before it.
 */
#[YamlObject('Cache')]
final readonly class Cache implements ValueProvider
{
    /**
     * @param int $lifetime In seconds
     * @param int $stale How much longer the old result can be used if getting a new one fails, in seconds
     * @param string $configuration Identifies the value. Added by YamlPass.
     * @param list<CacheKeyPart> $dependencies What the value depends on. Added by YamlPass.
     */
    public function __construct(
        private DataCache $cache,
        private ValueProvider $value,
        private int $lifetime,
        private int $stale = 0,
        private string $configuration = '',
        private array $dependencies = [],
    ) {
    }

    public function resolve(Context $context): mixed
    {
        $keyParts = array_map(
            static fn(CacheKeyPart $dependency): string => $dependency->getCacheKeyPart($context),
            $this->dependencies
        );

        return $this->cache->remember(
            serialize([$this->configuration, $keyParts]),
            $this->lifetime,
            fn(): mixed => $this->value->resolve($context),
            $this->stale,
            $context
        );
    }
}
