<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Cache;

use Mabolek\Highlevel\Cache\DataCache;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Http\HttpStatusException;
use Mabolek\Highlevel\Value\Flow\StopQuietlyException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Cache\Backend\TransientMemoryBackend;
use TYPO3\CMS\Core\Cache\CacheDataCollector;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class DataCacheTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    private VariableFrontend $cache;

    private DataCache $subject;

    private int $calls = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $backend = new TransientMemoryBackend();
        $this->cache = new VariableFrontend('highlevel', $backend);
        $backend->setCache($this->cache);
        $this->subject = new DataCache($this->cache, new NullLogger());
    }

    #[Test]
    public function freshResultIsNotCreatedAgain(): void
    {
        self::assertSame('result 1', $this->subject->remember('key', 60, $this->create(...)));
        self::assertSame('result 1', $this->subject->remember('key', 60, $this->create(...)));
        self::assertSame(1, $this->calls);
    }

    #[Test]
    public function differentKeysHaveDifferentResults(): void
    {
        self::assertSame('result 1', $this->subject->remember('a', 60, $this->create(...)));
        self::assertSame('result 2', $this->subject->remember('b', 60, $this->create(...)));
    }

    #[Test]
    public function olderResultIsNotUsedIfValueStops(): void
    {
        $this->cache->set(hash('sha256', 'key'), [
            'value' => 'old',
            'freshUntil' => time() - 1,
            'usableUntil' => time() + 60,
        ]);

        $this->expectException(StopQuietlyException::class);

        $this->subject->remember('key', 60, static fn(): never => throw new StopQuietlyException(), 60);
    }

    public static function emptyResultDataProvider(): array
    {
        return ['null' => [null], 'false' => [false], 'empty text' => [''], 'empty list' => [[]]];
    }

    #[Test]
    #[DataProvider('emptyResultDataProvider')]
    public function emptyResultIsRemembered(mixed $result): void
    {
        $create = function () use ($result): mixed {
            $this->calls++;

            return $result;
        };

        $this->subject->remember('key', 60, $create);

        self::assertSame($result, $this->subject->remember('key', 60, $create));
        self::assertSame(1, $this->calls);
    }

    #[Test]
    public function expiredResultIsCreatedAgain(): void
    {
        $this->store('old', freshFor: -1, usableFor: 100);

        self::assertSame('result 1', $this->subject->remember('key', 60, $this->create(...), stale: 100));
    }

    #[Test]
    public function outdatedResultIsUsedIfCreatingFails(): void
    {
        $this->store('old', freshFor: -1, usableFor: 100);

        self::assertSame('old', $this->subject->remember('key', 60, $this->fail500(...), stale: 100));
    }

    #[Test]
    public function outdatedResultIsUsedForAWhileBeforeTryingAgain(): void
    {
        $this->store('old', freshFor: -1, usableFor: 100);

        $this->subject->remember('key', 60, $this->fail500(...), stale: 100);
        $this->subject->remember('key', 60, $this->fail500(...), stale: 100);

        self::assertSame(1, $this->calls);
    }

    #[Test]
    public function exceptionIsThrownIfOutdatedResultIsTooOld(): void
    {
        $this->store('old', freshFor: -100, usableFor: -1);

        $this->expectExceptionCode(500);

        $this->subject->remember('key', 60, $this->fail500(...), stale: 100);
    }

    #[Test]
    public function exceptionIsNotRemembered(): void
    {
        try {
            $this->subject->remember('key', 60, $this->fail500(...));
            self::fail('The exception must be passed on.');
        } catch (HttpStatusException $exception) {
            self::assertSame(500, $exception->getCode());
        }

        self::assertSame('result 2', $this->subject->remember('key', 60, $this->create(...)));
    }

    public static function goneStatusDataProvider(): array
    {
        return ['not found' => [404], 'gone' => [410]];
    }

    #[Test]
    #[DataProvider('goneStatusDataProvider')]
    public function outdatedResultIsNotUsedForDeletedItems(int $status): void
    {
        $this->store('old', freshFor: -1, usableFor: 100);

        $this->expectExceptionCode($status);

        $this->subject->remember(
            'key',
            60,
            static fn(): never => throw new HttpStatusException('Gone', $status),
            stale: 100
        );
    }

    #[Test]
    public function pageIsNotCachedLongerThanNewResult(): void
    {
        $lifetime = $this->getPageLifetime(
            fn(ContentElementContext $context): mixed => $this->subject
                ->remember('key', 60, $this->create(...), context: $context)
        );

        self::assertSame(60, $lifetime);
    }

    #[Test]
    public function pageIsNotCachedLongerThanRemainingLifetime(): void
    {
        $this->store('fresh', freshFor: 20, usableFor: 100);

        $lifetime = $this->getPageLifetime(
            fn(ContentElementContext $context): mixed => $this->subject
                ->remember('key', 3600, $this->create(...), context: $context)
        );

        self::assertLessThanOrEqual(20, $lifetime);
        self::assertGreaterThan(15, $lifetime);
    }

    #[Test]
    public function pageWithOutdatedResultIsCachedForAMinute(): void
    {
        $this->store('old', freshFor: -1, usableFor: 86400);

        $lifetime = $this->getPageLifetime(
            fn(ContentElementContext $context): mixed => $this->subject
                ->remember('key', 3600, $this->fail500(...), 86400, $context)
        );

        self::assertSame(60, $lifetime);
    }

    private function create(): string
    {
        $this->calls++;

        return 'result ' . $this->calls;
    }

    private function fail500(): never
    {
        $this->calls++;

        throw new HttpStatusException('Down', 500);
    }

    private function store(string $value, int $freshFor, int $usableFor): void
    {
        $this->cache->set(
            hash('sha256', 'key'),
            ['value' => $value, 'freshUntil' => time() + $freshFor, 'usableUntil' => time() + $usableFor]
        );
    }

    private function getPageLifetime(\Closure $callback): int
    {
        $collector = new CacheDataCollector();
        $request = (new ServerRequest())->withAttribute('frontend.cache.collector', $collector);

        $callback(new ContentElementContext('tt_content', [], $request, []));

        return $collector->resolveLifetime();
    }
}
