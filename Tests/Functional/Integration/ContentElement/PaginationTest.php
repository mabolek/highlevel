<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\ContentElement;

use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\Test;

final class PaginationTest extends AbstractContentElementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $news = array_map(static fn(int $number): array => ['title' => 'News ' . $number], range(1, 5));

        Service::answer('/news', $news);
        Service::answer('/split', static fn(array $query): array => [
            'data' => array_slice($news, (int)$query['offset'], (int)$query['limit']),
            'meta' => ['total' => count($news)],
        ]);
    }

    #[Test]
    public function listIsSplit(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'news');
        $first = $this->openAndGetBody('/events');
        $second = $this->openAndGetBody($this->getLink($first, 'Next'));
        $last = $this->openAndGetBody($this->getLink($first, '3'));

        self::assertSame(['News 1', 'News 2'], $this->getItems($first));
        self::assertSame(['News 3', 'News 4'], $this->getItems($second));
        self::assertSame(['News 5'], $this->getItems($last));
        self::assertSame('/events', $this->getLink($second, 'Previous'));
        self::assertSame(['GET /news'], Service::$requests);
    }

    #[Test]
    public function editorSetsNumberOfItems(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'news', ['perPage' => 4]);

        self::assertCount(4, $this->getItems($this->openAndGetBody('/events')));
    }

    #[Test]
    public function navigationIsHiddenIfThereIsOnlyOnePage(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'news', ['perPage' => 5]);

        self::assertStringNotContainsString('<nav', $this->openAndGetBody('/events'));
    }

    #[Test]
    public function serviceSplitsList(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'splitnews');
        $first = $this->openAndGetBody('/events');
        $last = $this->openAndGetBody($this->getLink($first, '3'));

        self::assertSame(['News 1', 'News 2'], $this->getItems($first));
        self::assertSame(['News 5'], $this->getItems($last));
        self::assertSame(['GET /split?offset=0&limit=2', 'GET /split?offset=4&limit=2'], Service::$requests);
    }

    #[Test]
    public function pageThatNoLongerExistsIsNotFound(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'splitnews');
        $link = $this->getLink($this->openAndGetBody('/events'), '3');
        Service::answer('/split', ['data' => [], 'meta' => ['total' => 1]]);

        self::assertSame(404, $this->open($link)->getStatusCode());
    }

    #[Test]
    public function onlyOneOfTwoListsChangesThePage(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'news');
        $this->createElement(11, self::EVENTS_PAGE, 'news');
        $second = $this->openAndGetBody($this->getLink($this->openAndGetBody('/events'), 'Next'));
        $items = $this->getItems($second);
        sort($items);

        self::assertSame(['News 1', 'News 2', 'News 3', 'News 4'], $items);
    }

    #[Test]
    public function pagesCanHaveReadableAddressesWithoutHash(): void
    {
        $this->writeSite(['routeEnhancers' => [
            'News' => [
                'type' => 'Simple',
                'limitToPages' => [self::EVENTS_PAGE],
                'routePath' => '/page-{page}',
                '_arguments' => ['page' => 'highlevel/page/10'],
                'aspects' => ['page' => ['type' => 'StaticRangeMapper', 'start' => '1', 'end' => '100']],
            ],
        ]]);
        $this->createElement(10, self::EVENTS_PAGE, 'news');

        self::assertSame('/events/page-2', $this->getLink($this->openAndGetBody('/events'), 'Next'));
        self::assertSame(['News 3', 'News 4'], $this->getItems($this->openAndGetBody('/events/page-2')));
        self::assertSame(404, $this->open('/events/page-50')->getStatusCode());
    }
}
