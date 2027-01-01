<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\FieldButton;

use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

final class RunFieldButtonCommandTest extends AbstractHighlevelTestCase
{
    private const DESCRIBE = 'highlevel-highlevel_test-describe';
    private const SHOUT = 'mabolek-highleveltest-shout';

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Pages.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Users.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Files.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/ManyFiles.csv');

        foreach (['right.txt', 'wrong.txt', 'a.txt', 'b.txt', 'c.pdf'] as $fileName) {
            file_put_contents($this->instancePath . '/fileadmin/' . $fileName, $fileName);
        }

        $user = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($user);
        Service::answer(
            '/describe',
            static fn(array $query, string $body): array => [
                'text' => 'About ' . base64_decode(json_decode($body, true)['image'], true),
            ]
        );
    }

    /**
     * 11 already has a text, 13 is a PDF file, 14 is a missing file, and 15 is a translation.
     */
    #[Test]
    public function onlyEmptyFieldsOfSuitableFilesAreFilled(): void
    {
        $tester = $this->runButton(['field' => 'sys_file_metadata.alternative']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('3 changed, 0 unchanged, 0 failed', $tester->getDisplay());
        self::assertSame(
            [
                1 => 'About right.txt',
                10 => 'About a.txt',
                11 => 'Existing',
                12 => 'About b.txt',
                13 => '',
                14 => '',
                15 => '',
            ],
            $this->getTexts('sys_file_metadata', 'alternative')
        );
        self::assertCount(3, Service::$requests);
    }

    #[Test]
    public function dryRunNeitherAsksTheServiceNorChangesRecords(): void
    {
        $tester = $this->runButton(['field' => 'sys_file_metadata.alternative', '--dry-run' => true, '--limit' => '1']);

        self::assertStringContainsString(
            'can be used for 3 record(s). This run would stop after 1.',
            $this->getText($tester)
        );
        self::assertSame([], Service::$requests);
        self::assertSame('', $this->getTexts('sys_file_metadata', 'alternative')[10]);
    }

    #[Test]
    public function limitStopsAndNextRunContinues(): void
    {
        $tester = $this->runButton(['field' => 'sys_file_metadata.alternative', '--limit' => '2']);

        self::assertCount(2, Service::$requests);
        self::assertStringContainsString('There are more records. Continue with --after=10.', $this->getText($tester));

        $tester = $this->runButton(['field' => 'sys_file_metadata.alternative', '--limit' => '2']);

        self::assertCount(3, Service::$requests);
        self::assertStringNotContainsString('There are more records', $this->getText($tester));
    }

    #[Test]
    public function otherLanguageCanBeSelected(): void
    {
        $this->runButton(['field' => 'sys_file_metadata.alternative', '--language' => '1']);

        self::assertSame('About a.txt', $this->getTexts('sys_file_metadata', 'alternative')[15]);
        self::assertCount(1, Service::$requests);
    }

    #[Test]
    public function existingTextsAreOnlyReplacedOnRequest(): void
    {
        $this->runButton(['field' => 'sys_file_metadata.alternative', '--overwrite' => true, '--after' => '10']);

        self::assertSame('About wrong.txt', $this->getTexts('sys_file_metadata', 'alternative')[11]);
        self::assertSame('', $this->getTexts('sys_file_metadata', 'alternative')[1]);
    }

    #[Test]
    public function answerNoStopsOverwriting(): void
    {
        $tester = $this->runButton(['field' => 'sys_file_metadata.alternative', '--overwrite' => true], ['no']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function errorsAreShownAndDoNotStopOtherRecords(): void
    {
        Service::answer(
            '/describe',
            static fn(array $query, string $body): array => str_contains($body, base64_encode('a.txt'))
                ? ['wrong' => 1]
                : ['text' => 'Fine']
        );
        $tester = $this->runButton(['field' => 'sys_file_metadata.alternative']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('There is nothing at "text".', $this->getText($tester));
        self::assertStringContainsString('2 changed, 0 unchanged, 1 failed', $tester->getDisplay());
        self::assertSame('', $this->getTexts('sys_file_metadata', 'alternative')[10]);
    }

    #[Test]
    public function recordsCanStop(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tt_content');

        foreach (['quiet', 'error', 'other'] as $index => $header) {
            $connection->insert('tt_content', ['uid' => $index + 20, 'pid' => 1, 'header' => $header]);
        }

        $tester = $this->runButton([
            'button' => 'highlevel-highlevel_test-check',
            'field' => 'tt_content.header',
            '--overwrite' => true,
        ]);

        self::assertStringContainsString('1 changed, 1 unchanged, 1 failed', $tester->getDisplay());
        self::assertStringContainsString('20 quiet: Nothing to do', $tester->getDisplay());
        self::assertStringContainsString('21 error: Not like this.', $tester->getDisplay());
        self::assertSame(
            [20 => 'quiet', 21 => 'error', 22 => 'other!'],
            $this->getTexts('tt_content', 'header')
        );
    }

    #[Test]
    public function stopsIfServiceIsDown(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tt_content');

        for ($uid = 100; $uid < 115; $uid++) {
            $connection->insert('tt_content', ['uid' => $uid, 'pid' => 2, 'header' => 'client']);
        }

        $tester = $this->runButton(['button' => 'mabolek-highleveltest-broken', '--overwrite' => true]);

        self::assertStringContainsString('0 changed, 0 unchanged, 10 failed', $tester->getDisplay());
        self::assertStringContainsString('Stopped after 10 errors in a row.', $this->getText($tester));
        self::assertStringNotContainsString('secret-key', $tester->getDisplay());
    }

    /**
     * There are more records than are loaded at once. The history proves that DataHandler was used.
     */
    #[Test]
    public function manyRecordsAreChangedWithHistory(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tt_content');

        for ($uid = 1; $uid <= 205; $uid++) {
            $connection->insert('tt_content', ['uid' => $uid, 'pid' => 2, 'header' => 'hello']);
        }

        $tester = $this->runButton(['button' => self::SHOUT, '--overwrite' => true, '--limit' => '0']);

        self::assertStringContainsString('205 changed', $tester->getDisplay());
        self::assertSame(['HELLO!'], array_values(array_unique($this->getTexts('tt_content', 'header'))));
        self::assertSame(
            205,
            $this->getConnectionPool()
                ->getConnectionForTable('sys_history')
                ->count('*', 'sys_history', ['tablename' => 'tt_content'])
        );
    }

    public static function invalidInputDataProvider(): array
    {
        return [
            'unknown button' => [['button' => 'unknown'], 'There is no button "unknown".'],
            'several fields' => [
                [],
                'Which field? Available: sys_file_metadata.alternative, sys_file_reference.alternative.',
            ],
            'other field' => [['field' => 'be_users.password'], 'does not belong to "be_users.password".'],
            'invalid limit' => [
                ['field' => 'sys_file_metadata.alternative', '--limit' => '-1'],
                '"--limit" must be a number',
            ],
            'invalid language' => [
                ['field' => 'sys_file_metadata.alternative', '--language' => 'de'],
                '"--language" must be a number',
            ],
        ];
    }

    #[Test]
    #[DataProvider('invalidInputDataProvider')]
    public function invalidInputIsExplained(array $input, string $expectedMessage): void
    {
        $tester = $this->runButton($input);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertStringContainsString($expectedMessage, $this->getText($tester));
        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function listShowsButtonsWithTheirFields(): void
    {
        $tester = new CommandTester($this->get(CommandRegistry::class)->get('highlevel:button:list'));
        $tester->execute([]);

        self::assertMatchesRegularExpression(
            '/' . self::DESCRIBE . ' +Describe +sys_file_metadata\.alternative/',
            $tester->getDisplay()
        );
    }

    /**
     * @param list<string> $answers Without answers, there is nobody to ask, as in the scheduler
     */
    private function runButton(array $input, array $answers = []): CommandTester
    {
        $tester = new CommandTester($this->get(CommandRegistry::class)->get('highlevel:button:run'));
        $tester->setInputs($answers);
        $tester->execute([...['button' => self::DESCRIBE], ...$input], ['interactive' => $answers !== []]);

        return $tester;
    }

    private function getText(CommandTester $tester): string
    {
        return (string)preg_replace('/\s+/', ' ', $tester->getDisplay());
    }

    /**
     * @return array<int, string> By UID
     */
    private function getTexts(string $table, string $field): array
    {
        $rows = $this->getConnectionPool()
            ->getQueryBuilderForTable($table)
            ->select('uid', $field)
            ->from($table)
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllKeyValue();

        return array_map(strval(...), $rows);
    }
}
