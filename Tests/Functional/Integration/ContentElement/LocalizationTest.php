<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\ContentElement;

use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class LocalizationTest extends AbstractContentElementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
    }

    #[Test]
    public function textsAreInLanguageOfPage(): void
    {
        Service::answer('/greet', static fn(array $query): array => [
            'name' => $query['text'] . ' ' . $query['name'] . ' ' . substr($query['raw'], 0, 4),
        ]);
        $this->createElement(10, self::EVENTS_PAGE, 'localizedelement');
        $this->createElement(11, self::EVENTS_PAGE, 'localizedelement', [], 1);

        // The cache must not mix up the languages.
        self::assertStringContainsString('>Hello you! you LLL:</p>', $this->openAndGetBody('/events'));
        self::assertStringContainsString('>Hallo du! du LLL:</p>', $this->openAndGetBody('/de/termine'));
        self::assertCount(2, Service::$requests);
    }

    #[Test]
    public function messageIsInLanguageOfPage(): void
    {
        $this->createElement(10, self::EVENTS_PAGE, 'failingelement');
        $this->createElement(11, self::EVENTS_PAGE, 'failingelement', [], 1);

        self::assertStringContainsString('Error: Not today.', $this->openAndGetBody('/events'));
        self::assertStringContainsString('Error: Heute nicht.', $this->openAndGetBody('/de/termine'));
    }

    #[Test]
    public function defaultOfInputFieldIsInLanguageOfEditor(): void
    {
        $tools = $this->get(FlexFormTools::class);
        $schema = $this->get(TcaSchemaFactory::class)->get('tt_content');
        $contentType = 'highleveltest_localizedelement';
        $identifier = $tools->getDataStructureIdentifier(
            $GLOBALS['TCA']['tt_content']['columns']['pi_flexform'],
            'tt_content',
            'pi_flexform',
            ['CType' => $contentType],
            $schema
        );
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('de');

        $dataStructure = $tools->parseDataStructureByIdentifier($identifier, $schema);

        self::assertSame('du', $dataStructure['sheets']['sDEF']['ROOT']['el']['name']['config']['default']);
    }
}
