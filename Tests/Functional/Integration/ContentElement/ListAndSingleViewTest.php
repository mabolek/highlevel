<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\ContentElement;

use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class ListAndSingleViewTest extends AbstractContentElementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Service::answer('/events', [
            'events' => [['id' => 'a/1', 'name' => 'Concert <b>'], ['id' => 2, 'name' => 'Fair']],
        ]);
        Service::answer('/events/a%2F1', ['name' => 'Concert <b>']);
        Service::answer('/simple', [['sku' => 'b-1', 'name' => 'Book'], ['sku' => 'b-2', 'name' => 'Record']]);
    }

    #[Test]
    public function listIsRenderedAndEscaped(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['city' => 'Accra & Tema']);

        self::assertSame(['Concert &lt;b&gt;', 'Fair'], $this->getItems($this->openAndGetBody('/events')));
        self::assertSame(['GET /events?city=Accra%20%26%20Tema'], Service::$requests);
    }

    #[Test]
    public function singleViewIsRenderedOnSamePage(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events');
        $link = $this->getLink($this->openAndGetBody('/events'), 'item');
        $html = $this->openAndGetBody($link);

        self::assertStringStartsWith('/events?', $link);
        self::assertStringContainsString('<p class="detail">Concert &lt;b&gt;</p>', $html);
        self::assertStringContainsString('<title>Concert &lt;b&gt;</title>', $html);
        self::assertSame('/events', $this->getLink($html, 'list'));
        self::assertSame('GET /events/a%2F1', end(Service::$requests));
    }

    #[Test]
    public function singleViewCanBeOnSeparatePage(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events', ['singleViewPage' => self::SECOND_PAGE]);
        $this->createElement(11, self::SECOND_PAGE, 'events');

        $link = $this->getLink($this->openAndGetBody('/events'), 'item');

        self::assertStringStartsWith('/second?', $link);
        self::assertStringContainsString('Concert', $this->openAndGetBody($link));
    }

    #[Test]
    public function itemIsTakenFromListIfThereIsNoRequestForSingleItems(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'simple');
        $html = $this->openAndGetBody($this->getLink($this->openAndGetBody('/events'), 'Record'));

        self::assertStringContainsString('<p class="detail">Record</p>', $html);
        self::assertSame(['GET /simple', 'GET /simple'], Service::$requests);
    }

    #[Test]
    public function itemThatNoLongerExistsIsNotFound(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events');
        $link = $this->getLink($this->openAndGetBody('/events'), 'Fair');

        self::assertSame(404, $this->open($link)->getStatusCode());
    }

    #[Test]
    public function itemThatIsNoLongerInListIsNotFound(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'simple');
        $link = $this->getLink($this->openAndGetBody('/events'), 'Record');
        Service::answer('/simple', [['sku' => 'b-1', 'name' => 'Book']]);

        self::assertSame(404, $this->open($link)->getStatusCode());
    }

    #[Test]
    public function inventedItemIsNotRequested(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'events');

        self::assertSame(404, $this->open('/events?highlevel[highleveltest_events]=1')->getStatusCode());
        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function pageIsRenderedIfServiceFails(): void
    {
        Service::answer('/events', [], 500);
        $this->createElement(10, self::EVENTS_PAGE, 'events');

        self::assertStringContainsString('ERROR', $this->openAndGetBody('/events'));
    }

    #[Test]
    public function wrongDataIsAnError(): void
    {
        Service::answer('/events', ['events' => ['not' => 'a list']]);
        $this->createElement(10, self::EVENTS_PAGE, 'events');

        self::assertStringContainsString('ERROR', $this->openAndGetBody('/events'));
    }

    #[Test]
    public function phpElementIsRendered(): void
    {
        Service::answer('/weather', ['temperature' => 7]);
        $this->createElement(10, self::EVENTS_PAGE, 'weather', ['city' => 'Oslo']);

        self::assertStringContainsString('<p class="detail">Oslo: 7</p>', $this->openAndGetBody('/events'));
    }

    #[Test]
    public function elementThatStopsQuietlyIsNotRendered(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'checkelement', ['text' => 'quiet']);

        self::assertStringNotContainsString('c10', $this->openAndGetBody('/events'));
    }

    #[Test]
    public function elementThatStopsWithErrorHasMessage(): void
    {
        Service::answer('/check', ['name' => 'Good']);
        $this->createElement(10, self::EVENTS_PAGE, 'checkelement', ['text' => 'error']);
        $this->createElement(11, self::EVENTS_PAGE, 'checkelement', ['text' => 'label']);
        $this->createElement(12, self::EVENTS_PAGE, 'checkelement', ['text' => 'other']);

        $html = $this->openAndGetBody('/events');

        self::assertStringContainsString('<p class="check">Error: Not like this.</p>', $html);
        self::assertStringContainsString('<p class="check">Error: Stopped.</p>', $html);
        self::assertStringContainsString('<p class="check">Good</p>', $html);
    }

    #[Test]
    public function templateCanBeOverridden(): void
    {
        $path = $this->instancePath . '/typo3temp/var/tests/templates/';
        GeneralUtility::mkdir_deep($path);
        file_put_contents($path . 'Events.fluid.html', '<p>Overridden</p>');
        $this->writeSite([], "\nlib.contentElement.templateRootPaths.20 = " . $path . "\n");
        $this->createElement(10, self::EVENTS_PAGE, 'events');

        self::assertStringContainsString('<p>Overridden</p>', $this->openAndGetBody('/events'));
    }

    #[Test]
    public function elementIsRenderedWithTypoScriptRecord(): void
    {
        $this->writeSite(['dependencies' => []]);
        unlink($this->instancePath . '/typo3conf/sites/test/setup.typoscript');
        $this->setUpFrontendRootPage(1, [
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:highlevel/Tests/Functional/Fixtures/setup.typoscript',
            ],
        ]);
        $this->createElement(10, self::EVENTS_PAGE, 'events');

        self::assertCount(2, $this->getItems($this->openAndGetBody('/events')));
    }

    #[Test]
    public function itemsCanHaveReadableAddresses(): void
    {
        $this->writeSite(['routeEnhancers' => [
            'Events' => [
                'type' => 'Simple',
                'limitToPages' => [self::EVENTS_PAGE],
                'routePath' => '/{id}',
                'requirements' => ['id' => '[a-z0-9-]+'],
                '_arguments' => ['id' => 'highlevel/highleveltest_simple'],
            ],
        ]]);
        $this->createElement(10, self::EVENTS_PAGE, 'simple');
        $link = $this->getLink($this->openAndGetBody('/events'), 'Record');

        self::assertStringStartsWith('/events/b-2?cHash=', $link);
        self::assertStringContainsString('<p class="detail">Record</p>', $this->openAndGetBody($link));
    }
}
