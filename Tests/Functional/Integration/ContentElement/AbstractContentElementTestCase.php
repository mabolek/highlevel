<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\ContentElement;

use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

abstract class AbstractContentElementTestCase extends AbstractHighlevelTestCase
{
    protected const EVENTS_PAGE = 2;
    protected const SECOND_PAGE = 3;

    private const LANGUAGES = [
        [
            'languageId' => 0,
            'title' => 'English',
            'locale' => 'en_US.UTF-8',
            'base' => '/',
            'enabled' => true,
            'flag' => 'us',
        ],
        [
            'languageId' => 1,
            'title' => 'German',
            'locale' => 'de_DE.UTF-8',
            'base' => '/de/',
            'enabled' => true,
            'flag' => 'de',
            'fallbackType' => 'free',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Pages.csv');
        $this->writeSite();
    }

    protected function writeSite(array $configuration = [], string $additionalTypoScript = ''): void
    {
        $path = $this->instancePath . '/typo3conf/sites/test';
        GeneralUtility::mkdir_deep($path);

        file_put_contents($path . '/config.yaml', Yaml::dump([
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'dependencies' => ['typo3/fluid-styled-content'],
            'languages' => self::LANGUAGES,
            ...$configuration,
        ], 10));
        file_put_contents(
            $path . '/setup.typoscript',
            file_get_contents(dirname(__DIR__, 2) . '/Fixtures/setup.typoscript') . $additionalTypoScript
        );
        $this->get(CacheManager::class)->flushCaches();
    }

    protected function createElement(
        int $uid,
        int $pid,
        string $contentType,
        array $input = [],
        int $languageId = 0,
    ): void {
        $values = array_map(static fn(mixed $value): array => ['vDEF' => $value], $input);
        $flexForm = ['data' => ['sDEF' => ['lDEF' => $values]]];

        $this->getConnectionPool()->getConnectionForTable('tt_content')->insert('tt_content', [
            'uid' => $uid,
            'pid' => $pid,
            'CType' => 'highleveltest_' . $contentType,
            'sys_language_uid' => $languageId,
            'pi_flexform' => $this->get(FlexFormTools::class)->flexArray2Xml($flexForm),
        ]);
    }

    protected function open(string $url): ResponseInterface
    {
        return $this->executeFrontendSubRequest(new InternalRequest('https://example.com' . $url));
    }

    protected function openAndGetBody(string $url): string
    {
        $response = $this->open($url);

        self::assertSame(200, $response->getStatusCode(), (string)$response->getBody());

        return (string)$response->getBody();
    }

    /**
     * @return list<string>
     */
    protected function getItems(string $html): array
    {
        preg_match_all('/class="item"[^>]*>([^<]*)</', $html, $matches);

        return $matches[1];
    }

    /**
     * Finds the address of a link by its text or class name.
     */
    protected function getLink(string $html, string $textOrClass): string
    {
        $pattern = '/<a (?=[^>]*class="' . $textOrClass . '")[^>]*href="([^"]*)"'
            . '|href="([^"]*)"[^>]*>' . $textOrClass . '</';

        self::assertSame(1, preg_match($pattern, $html, $matches), 'No link "' . $textOrClass . '" in ' . $html);

        return html_entity_decode($matches[1] !== '' ? $matches[1] : $matches[2]);
    }

    protected function flushPages(): void
    {
        $this->get(CacheManager::class)->getCache('pages')->flush();
    }
}
