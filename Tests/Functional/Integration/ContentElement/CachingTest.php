<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\ContentElement;

use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\Test;

/**
 * Mistakes in this area would show the data of one element, language, or item in another one.
 */
final class CachingTest extends AbstractContentElementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Service::answer(
            '/events',
            static fn(array $query): array => ['events' => [['id' => 1, 'name' => 'In ' . $query['city']]]]
        );
        Service::answer('/events/1', ['name' => 'First']);
        Service::answer('/weather', static fn(array $query): array => ['temperature' => strlen($query['city'])]);
        Service::answer('/simple', [['sku' => 1, 'name' => 'Book']]);
    }

    #[Test]
    public function sameInputSharesData(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->createElement(11, self::SECOND_PAGE, 'events', ['city' => 'Oslo']);

        self::assertSame(['In Oslo'], $this->getItems($this->openAndGetBody('/events')));
        self::assertSame(['In Oslo'], $this->getItems($this->openAndGetBody('/second')));
        self::assertCount(1, Service::$requests);
    }

    #[Test]
    public function differentInputHasDifferentData(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->createElement(11, self::EVENTS_PAGE, 'events', ['city' => 'Accra']);
        $items = $this->getItems($this->openAndGetBody('/events'));
        sort($items);

        self::assertSame(['In Accra', 'In Oslo'], $items);
    }

    #[Test]
    public function sameInputInDifferentElementsHasDifferentData(): void
    {
        Service::answer('/concerts', ['events' => [['name' => 'Concert']]]);
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->createElement(11, self::SECOND_PAGE, 'concerts', ['city' => 'Oslo']);

        self::assertSame(['In Oslo'], $this->getItems($this->openAndGetBody('/events')));
        self::assertSame(['Concert'], $this->getItems($this->openAndGetBody('/second')));
    }

    #[Test]
    public function translationHasItsOwnInput(): void
    {
        $this->getConnectionPool()->getConnectionForTable('pages')->insert(
            'pages',
            [
                'uid' => 20,
                'pid' => 1,
                'title' => 'Termine',
                'slug' => '/termine',
                'sys_language_uid' => 1,
                'l10n_parent' => 2,
            ]
        );
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->createElement(11, self::EVENTS_PAGE, 'events', ['city' => 'Berlin'], 1);

        self::assertSame(['In Oslo'], $this->getItems($this->openAndGetBody('/events')));
        self::assertSame(['In Berlin'], $this->getItems($this->openAndGetBody('/de/termine')));
    }

    #[Test]
    public function changedInputHasNewData(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->openAndGetBody('/events');

        $this->getConnectionPool()->getConnectionForTable('tt_content')->delete('tt_content', ['uid' => 10]);
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Accra']);
        $this->flushPages();

        self::assertSame(['In Accra'], $this->getItems($this->openAndGetBody('/events')));
    }

    #[Test]
    public function listAndItemAreSeparate(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $html = $this->openAndGetBody($this->getLink($this->openAndGetBody('/events'), 'item'));

        self::assertStringContainsString('First', $html);
    }

    #[Test]
    public function phpElementUsesDataCache(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'weather', ['city' => 'Oslo']);
        $this->createElement(11, self::SECOND_PAGE, 'weather', ['city' => 'Oslo']);
        $this->openAndGetBody('/events');
        $this->openAndGetBody('/second');

        self::assertCount(1, Service::$requests);
    }

    #[Test]
    public function requestWithoutCacheIsRepeatedWhenPageIsRenderedAgain(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'simple');
        $this->openAndGetBody('/events');
        $this->flushPages();
        $this->openAndGetBody('/events');

        self::assertCount(2, Service::$requests);
    }

    #[Test]
    public function requestWithCacheIsNotRepeatedWhenPageIsRenderedAgain(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->openAndGetBody('/events');
        $this->flushPages();
        $this->openAndGetBody('/events');

        self::assertCount(1, Service::$requests);
    }

    #[Test]
    public function errorIsNotRemembered(): void
    {
        Service::answer('/events', [], 500);
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Oslo']);
        $this->openAndGetBody('/events');
        $this->flushPages();
        Service::answer('/events', ['events' => [['id' => 1, 'name' => 'Back again']]]);

        self::assertSame(['Back again'], $this->getItems($this->openAndGetBody('/events')));
    }

    #[Test]
    public function maintenancePageIsNotRemembered(): void
    {
        Service::answer('/news', '<html>Maintenance</html>');
        $this->createElement(10, self::EVENTS_PAGE, 'news');

        self::assertSame([], $this->getItems($this->openAndGetBody('/events')));

        Service::answer('/news', [['id' => 1, 'title' => 'Back again']]);
        $this->flushPages();

        self::assertSame(['Back again'], $this->getItems($this->openAndGetBody('/events')));
    }
}
