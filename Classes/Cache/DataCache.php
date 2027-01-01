<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Cache;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\HttpStatusException;
use Mabolek\Highlevel\Value\Flow\StopException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;

/**
 * Remembers the results of slow or paid work. Used by "!Cache" in YAML, and can be injected into your own classes.
 */
final readonly class DataCache
{
    private const RETRY_AFTER = 60;

    public function __construct(
        #[Autowire(service: 'cache.highlevel')]
        private FrontendInterface $cache,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Returns the cached result for $key, or calls $create and caches what it returns. Exceptions are not cached.
     *
     * @param string $key Must include everything that the result depends on
     * @param int $lifetime How long the result is fresh, in seconds
     * @param int $stale How much longer it can be used if $create fails, in seconds
     * @param Context|null $context Pass it on in a content element, so that the page is not cached longer than the data
     * @throws StopException If $create stops on purpose
     * @throws \Throwable The exception from $create, if there is no result that can be used
     */
    public function remember(
        string $key,
        int $lifetime,
        \Closure $create,
        int $stale = 0,
        ?Context $context = null,
    ): mixed {
        $identifier = hash('sha256', $key);
        $entry = $this->cache->get($identifier);
        $now = time();

        if (is_array($entry) && $entry['freshUntil'] > $now) {
            $this->limitPageCache($context, $entry['freshUntil'] - $now);

            return $entry['value'];
        }

        try {
            $value = $create();
        } catch (StopException $exception) {
            // On purpose, so older data must not take its place
            throw $exception;
        } catch (\Throwable $exception) {
            // "It does not exist" is an answer, not a failure.
            $isGone = $exception instanceof HttpStatusException && in_array($exception->getCode(), [404, 410], true);

            if (!is_array($entry) || $entry['usableUntil'] <= $now || $isGone) {
                throw $exception;
            }

            $this->logger->warning('Using outdated data, because loading new data failed', ['exception' => $exception]);

            // Wait before trying again, so that every visitor does not have to wait for a service that is down.
            $this->store(
                $identifier,
                $entry['value'],
                min($now + self::RETRY_AFTER, $entry['usableUntil']),
                $entry['usableUntil']
            );
            $this->limitPageCache($context, self::RETRY_AFTER);

            return $entry['value'];
        }

        $this->store($identifier, $value, $now + $lifetime, $now + $lifetime + $stale);
        $this->limitPageCache($context, $lifetime);

        return $value;
    }

    private function store(string $identifier, mixed $value, int $freshUntil, int $usableUntil): void
    {
        $this->cache->set(
            $identifier,
            ['value' => $value, 'freshUntil' => $freshUntil, 'usableUntil' => $usableUntil],
            [],
            max(1, $usableUntil - time())
        );
    }

    private function limitPageCache(?Context $context, int $lifetime): void
    {
        $context?->getRequest()->getAttribute('frontend.cache.collector')?->restrictMaximumLifetime($lifetime);
    }
}
