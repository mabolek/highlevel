<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value\Source;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\Source\Language;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class LanguageTest extends UnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $control = ['languageField' => 'sys_language_uid', 'transOrigPointerField' => 'l10n_parent'];
        $GLOBALS['TCA'] = [
            'tt_content' => ['ctrl' => $control],
            'pages' => ['ctrl' => $control],
            'sys_file_metadata' => ['ctrl' => $control],
            'tx_plain' => ['ctrl' => []],
        ];
    }

    #[Test]
    public function contentElementHasLanguageOfPage(): void
    {
        $language = $this->createSite(1, ['en_US', 'de_AT'])->getLanguageById(1);
        $context = new ContentElementContext(
            'tt_content',
            ['uid' => 1, 'sys_language_uid' => 0],
            (new ServerRequest())->withAttribute('language', $language),
            []
        );

        self::assertSame('de', $this->createSubject([])->resolve($context));
        self::assertSame('de-AT', $this->createSubject([], true)->resolve($context));
        self::assertSame('de-AT', $this->createSubject([], true)->getCacheKeyPart($context));
    }

    public static function recordDataProvider(): array
    {
        return [
            'default language' => ['tt_content', ['uid' => 5, 'pid' => 10, 'sys_language_uid' => 0], 'en'],
            'translation' => ['tt_content', ['uid' => 5, 'pid' => 10, 'sys_language_uid' => 1], 'de'],
            'all languages' => ['tt_content', ['uid' => 5, 'pid' => 10, 'sys_language_uid' => -1], 'en'],
            'other site' => ['tt_content', ['uid' => 5, 'pid' => 20, 'sys_language_uid' => 0], 'fr'],
            'table without languages' => ['tx_plain', ['uid' => 5, 'pid' => 10], 'en'],
            'page' => ['pages', ['uid' => 10, 'pid' => 0, 'sys_language_uid' => 0, 'l10n_parent' => 0], 'en'],
            'translated page' => [
                'pages',
                ['uid' => 11, 'pid' => 0, 'sys_language_uid' => 1, 'l10n_parent' => 10],
                'de',
            ],
            'file, sites agree' => ['sys_file_metadata', ['uid' => 5, 'pid' => 0, 'sys_language_uid' => 1], 'de'],
        ];
    }

    #[Test]
    #[DataProvider('recordDataProvider')]
    public function buttonHasLanguageOfRecord(string $table, array $record, string $expected): void
    {
        $subject = $this->createSubject([
            10 => $this->createSite(10, ['en_US', 'de_DE']),
            20 => $this->createSite(20, ['fr_FR', 'de_AT']),
        ]);

        self::assertSame($expected, $subject->resolve($this->createFieldContext($table, $record)));
    }

    public static function errorDataProvider(): array
    {
        return [
            'new record' => [[], false, 'Save the record before using this button.'],
            'sites have different languages' => [['uid' => 5, 'pid' => 0], false, 'different ones: en, fr.'],
            'sites have different regions' => [
                ['uid' => 5, 'pid' => 0, 'sys_language_uid' => 1],
                true,
                'different ones: de-DE, de-AT.',
            ],
            'no site has the language' => [
                ['uid' => 5, 'pid' => 0, 'sys_language_uid' => 7],
                false,
                'No site has a language with the ID 7.',
            ],
        ];
    }

    #[Test]
    #[DataProvider('errorDataProvider')]
    public function unclearLanguageThrowsException(array $record, bool $withRegion, string $expectedMessage): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->createSubject([
            10 => $this->createSite(10, ['en_US', 'de_DE']),
            20 => $this->createSite(20, ['fr_FR', 'de_AT']),
        ], $withRegion)->resolve($this->createFieldContext('sys_file_metadata', $record));
    }

    /**
     * @param array<int, Site> $sites By page ID
     */
    private function createSubject(array $sites, bool $withRegion = false): Language
    {
        $siteFinder = self::createStub(SiteFinder::class);
        $siteFinder->method('getAllSites')->willReturn($sites);
        $siteFinder->method('getSiteByPageId')->willReturnCallback(static fn(int $pageId): Site => $sites[$pageId]);

        return new Language($siteFinder, $withRegion);
    }

    private function createFieldContext(string $table, array $record): FieldContext
    {
        return new FieldContext($table, 'title', (string)($record['uid'] ?? 'NEW1'), '', $record, new ServerRequest());
    }

    /**
     * @param list<string> $locales
     */
    private function createSite(int $rootPageId, array $locales): Site
    {
        $languages = [];

        foreach ($locales as $languageId => $locale) {
            $languages[] = [
                'languageId' => $languageId,
                'title' => $locale,
                'locale' => $locale . '.UTF-8',
                'base' => '/' . $languageId . '/',
            ];
        }

        return new Site('site-' . $rootPageId, $rootPageId, ['base' => '/', 'languages' => $languages]);
    }
}
