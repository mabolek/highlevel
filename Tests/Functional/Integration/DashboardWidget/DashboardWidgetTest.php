<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\DashboardWidget;

use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Dashboard\Factory\WidgetSettingsFactory;
use TYPO3\CMS\Dashboard\WidgetRegistry;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;

final class DashboardWidgetTest extends AbstractHighlevelTestCase
{
    private const ORDERS = 'widget-highlevel-highlevel_test-orders';
    private const ANSWER = 'widget-highlevel-highlevel_test-answer';
    private const OWN = 'widget-highlevel-highlevel_test-ownwidget';
    private const GREETING = 'widget-mabolek-highleveltest-greeting';

    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Users.csv');

        $this->request = (new ServerRequest('https://example.com/typo3/ajax/dashboard/widget/get'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams([]));
        $GLOBALS['TYPO3_REQUEST'] = $this->request;
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)
            ->createFromUserPreferences($this->setUpBackendUser(1));
    }

    #[Test]
    public function widgetIsRegistered(): void
    {
        $widgets = $this->get(WidgetRegistry::class)->getAllWidgets();

        self::assertSame('Orders', $widgets[self::ORDERS]->getTitle());
        self::assertSame(['general'], $widgets[self::ORDERS]->getGroupNames());
        self::assertSame('medium', $widgets[self::ORDERS]->getWidth());
        self::assertSame(self::ORDERS, $widgets[self::ORDERS]->getIconIdentifier());
        self::assertTrue($this->get(IconRegistry::class)->isRegistered(self::ORDERS));
        self::assertArrayHasKey(self::GREETING, $widgets);
    }

    #[Test]
    public function settingsAreSentToService(): void
    {
        Service::answer('/orders', ['orders' => []]);

        $this->render(self::ORDERS);
        $this->render(self::ORDERS, ['status' => 'paid', 'limit' => 7]);

        self::assertSame([
            'GET /orders?status=open&limit=3&language=en',
            'GET /orders?status=paid&limit=7&language=en',
        ], Service::$requests);
    }

    #[Test]
    public function languageOfUserIsUsed(): void
    {
        Service::answer('/orders', ['orders' => []]);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('da');

        $this->render(self::ORDERS);

        self::assertSame(['GET /orders?status=open&limit=3&language=da'], Service::$requests);
    }

    #[Test]
    public function listIsShown(): void
    {
        Service::answer('/orders', ['orders' => [
            ['name' => 'A & B', 'url' => 'https://example.com/1'],
            ['name' => 'Bad', 'url' => 'javascript:alert(1)'],
            ['name' => 'No link'],
        ]]);

        $html = $this->render(self::ORDERS);

        self::assertMatchesRegularExpression('#<a href="https://example.com/1"[^>]*>A &amp; B</a>#', $html);
        self::assertStringContainsString('Bad', $html);
        self::assertStringNotContainsString('javascript', $html);
        self::assertSame(3, substr_count($html, '<li>'));
    }

    public static function answerDataProvider(): array
    {
        return [
            'number' => [42, 'widget-number-number">42<'],
            'zero' => [0, 'widget-number-number">0<'],
            'short text' => ['1 234 €', 'widget-number-number">1 234 €<'],
            'long text' => ['Everything is as it should be.', '<p style="white-space: pre-line">Everything'],
            'HTML' => ['<b>', '&lt;b&gt;'],
            'list of texts' => [['One', 'Two'], 'Two'],
            'nothing' => ['', 'There is nothing to show.'],
            'empty list' => [[], 'There is nothing to show.'],
            'list without itemTitle' => [[['name' => 'x']], 'Use &quot;itemTitle&quot; to say where the title is'],
        ];
    }

    #[Test]
    #[DataProvider('answerDataProvider')]
    public function valueIsShown(mixed $answer, string $expected): void
    {
        Service::answer('/answer', ['answer' => $answer]);

        self::assertStringContainsString($expected, $this->render(self::ANSWER));
    }

    #[Test]
    public function ownTemplateIsUsed(): void
    {
        Service::answer('/answer', ['answer' => '<42>']);

        self::assertSame('<b>&lt;42&gt;</b>', trim($this->render(self::OWN)));
    }

    #[Test]
    public function widgetCanStop(): void
    {
        $identifier = 'widget-highlevel-highlevel_test-checkwidget';

        self::assertSame('<b>fine</b>', trim($this->render($identifier, ['text' => 'fine'])));
        self::assertStringContainsString(
            'There is nothing to show.',
            $this->render($identifier, ['text' => 'quiet'])
        );
        self::assertStringContainsString('Not like this.', $this->render($identifier, ['text' => 'error']));
    }

    #[Test]
    public function defaultAndErrorAreInLanguageOfUser(): void
    {
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('de');
        $widget = $this->get(WidgetRegistry::class)
            ->getAvailableWidget($this->request, 'widget-highlevel-highlevel_test-checkwidget');
        self::assertInstanceOf(WidgetRendererInterface::class, $widget);

        self::assertSame('du', $widget->getSettingsDefinitions()[0]->default);

        Service::answer('/orders', 'Oops');

        self::assertStringContainsString('Unbrauchbar. Kein JSON.', $this->render(self::ORDERS));
    }

    #[Test]
    public function phpClassIsUsed(): void
    {
        self::assertStringContainsString('Hello &lt;you&gt;', $this->render(self::GREETING));
        self::assertStringContainsString('Hello &lt;all&gt;', $this->render(self::GREETING . '-1'));
        self::assertStringContainsString('Hello &lt;me&gt;', $this->render(self::GREETING, ['name' => 'me']));
    }

    #[Test]
    public function errorIsShownWithoutAddress(): void
    {
        Service::$isDown = true;

        foreach ([self::ANSWER, self::OWN] as $identifier) {
            $html = $this->render($identifier);

            self::assertStringContainsString('The data could not be loaded.', $html);
            self::assertStringContainsString('The service could not be reached.', $html);
            self::assertStringNotContainsString('service.example.com', $html);
        }
    }

    private function render(string $identifier, array $settings = []): string
    {
        $registry = $this->get(WidgetRegistry::class);
        $widget = $registry->getAvailableWidget($this->request, $identifier);
        self::assertInstanceOf(WidgetRendererInterface::class, $widget);

        $result = $widget->renderWidget(new WidgetContext(
            'test',
            [],
            $registry->getAllWidgets()[$identifier],
            $this->get(WidgetSettingsFactory::class)
                ->createSettings('test', $settings, $widget->getSettingsDefinitions()),
            $this->request
        ));

        self::assertTrue($result->refreshable);

        return $result->content;
    }
}
