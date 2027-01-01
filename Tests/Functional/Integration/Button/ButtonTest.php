<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\Button;

use Mabolek\Highlevel\Integration\Button\ButtonController;
use Mabolek\Highlevel\Integration\Button\MenuItems;
use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\RecordList\DatabaseRecordList;
use TYPO3\CMS\Backend\RecordList\Event\ModifyRecordListRecordActionsEvent;
use TYPO3\CMS\Backend\Template\Components\Buttons\GenericButton;
use TYPO3\CMS\Backend\Template\Components\ComponentGroup;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\ResourceInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Filelist\Event\ProcessFileListActionsEvent;

final class ButtonTest extends AbstractHighlevelTestCase
{
    private const MEDIA = 'highlevel-highlevel_test-describemedia';
    private const FLAT_MEDIA = 'highlevel-highlevel_test-describeflatmedia';
    private const SHORT_TITLES = 'highlevel-highlevel_test-shorttitles';
    private const TELL_TITLE = 'highlevel-highlevel_test-telltitle';
    private const RENDER_TITLE = 'highlevel-highlevel_test-rendertitle';
    private const CHECK_RECORD = 'highlevel-highlevel_test-checkrecord';
    private const CHECK_TEXT = 'highlevel-highlevel_test-checktext';
    private const CHECK_FILES = 'highlevel-highlevel_test-checkfiles';
    private const COPY = 'highlevel-highlevel_test-copy';
    private const GENERATE = 'highlevel-highlevel_test-generateinfolder';
    private const GREET = 'highlevel-highlevel_test-greetfolder';
    private const IMAGE_FOR_PAGE = 'highlevel-highlevel_test-imageforrecord';
    private const TEXT_FOR_PAGE = 'highlevel-highlevel_test-textforfiles';
    private const SHOUT = 'highlevel-highlevel_test-shoutheader';
    private const COUNT_PAGE = 'mabolek-highleveltest-countletters';
    private const COUNT_RECORD = 'mabolek-highleveltest-countletters-1';

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Pages', 'Users', 'Content', 'Files', 'ManyFiles', 'Buttons'] as $file) {
            $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/' . $file . '.csv');
        }

        GeneralUtility::mkdir_deep($this->instancePath . '/fileadmin/sub/deep');

        foreach (['right.txt', 'wrong.txt', 'a.txt', 'c.pdf', 'sub/one.txt', 'sub/deep/two.txt'] as $name) {
            file_put_contents($this->instancePath . '/fileadmin/' . $name, basename($name, '.txt'));
        }
    }

    public static function targetDataProvider(): array
    {
        return [
            'file' => [self::MEDIA, 'sys_file_metadata', '1:/wrong.txt', ['wrong.txt']],
            'file with another extension' => [self::MEDIA, 'sys_file_metadata', '1:/c.pdf', []],
            'folder with subfolders, new files, and files with other extensions' => [
                self::MEDIA,
                'sys_file_metadata',
                '1:/',
                ['a.txt', 'one.txt', 'right.txt', 'two.txt', 'wrong.txt'],
            ],
            'subfolder' => [self::MEDIA, 'sys_file_metadata', '1:/sub/', ['one.txt', 'two.txt']],
            'folder without subfolders' => [self::FLAT_MEDIA, 'sys_file_metadata', '1:/sub/', ['one.txt']],
            'page with subpages' => [
                self::SHORT_TITLES,
                'pages',
                '1',
                ['Child of Events', 'Events', 'Forbidden', 'Only Visible', 'Root', 'Second'],
            ],
            'page without subpages' => [self::TELL_TITLE, 'pages', '1', ['Root']],
            'record' => [self::SHOUT, 'tt_content', '1', ['Editable']],
            'unknown record' => [self::SHOUT, 'tt_content', '99', []],
        ];
    }

    #[Test]
    #[DataProvider('targetDataProvider')]
    public function recordsAreFound(string $identifier, string $table, string $target, array $expectedTitles): void
    {
        $titles = $this->findTitles($identifier, $table, $target);

        self::assertSame($expectedTitles, $titles);
    }

    #[Test]
    public function findingRecordsChangesNothing(): void
    {
        $data = $this->getData($this->findRecords(self::MEDIA, 'sys_file_metadata', '1:/'));

        self::assertSame('Describe', $data['label']);
        self::assertTrue($data['confirm']);
        self::assertTrue($data['savesText']);
        self::assertSame('Stop', $data['labels']['stop']);
        self::assertSame('Existing', array_column($data['records'], 'text', 'title')['wrong.txt']);
        self::assertSame('', $this->getText('sys_file_metadata', 'alternative', 1));
    }

    #[Test]
    public function allLabelsExist(): void
    {
        $data = $this->getData($this->findRecords(self::MEDIA, 'sys_file_metadata', '1:/'));

        self::assertNotContains('', $data['labels']);
    }

    public static function saveDataProvider(): array
    {
        return [
            'text of a file' => [self::MEDIA, 'sys_file_metadata', 'alternative', 1, 'RIGHT!'],
            'text of a page' => [self::SHORT_TITLES, 'pages', 'nav_title', 2, 'Even…'],
            'text of a record' => [self::SHOUT, 'tt_content', 'header', 1, 'EDITABLE!'],
        ];
    }

    #[Test]
    #[DataProvider('saveDataProvider')]
    public function textIsSaved(string $identifier, string $table, string $field, int $uid, string $expected): void
    {
        $response = $this->useButton($identifier, $table, $uid);

        self::assertSame(['isChanged' => true, 'text' => $expected], $this->getData($response));
        self::assertSame($expected, $this->getText($table, $field, $uid));
    }

    public static function stopDataProvider(): array
    {
        return [
            'without field' => [self::CHECK_RECORD, 'tt_content', 'header'],
            'field with text' => [self::CHECK_TEXT, 'tt_content', 'header'],
            'field with files' => [self::CHECK_FILES, 'pages', 'title'],
        ];
    }

    #[Test]
    #[DataProvider('stopDataProvider')]
    public function buttonCanStop(string $button, string $table, string $field): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable($table);
        $connection->update($table, [$field => 'quiet'], ['uid' => 1]);

        self::assertSame(
            ['isChanged' => false, 'text' => '', 'isStopped' => true],
            $this->getData($this->useButton($button, $table, 1))
        );

        $connection->update($table, [$field => 'error'], ['uid' => 1]);
        $response = $this->useButton($button, $table, 1);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(['message' => 'Not like this.'], $this->getData($response));
    }

    #[Test]
    public function sameTextIsNotSaved(): void
    {
        $this->useButton(self::MEDIA, 'sys_file_metadata', 1);

        self::assertFalse($this->getData($this->useButton(self::MEDIA, 'sys_file_metadata', 1))['isChanged']);
    }

    #[Test]
    public function textThatWasAddedInTheMeantimeIsKept(): void
    {
        $response = $this->useButton(self::MEDIA, 'sys_file_metadata', 11, ['onlyEmpty' => '1']);

        self::assertSame(['isChanged' => false, 'text' => 'Existing'], $this->getData($response));
        self::assertSame('Existing', $this->getText('sys_file_metadata', 'alternative', 11));
    }

    public static function messageDataProvider(): array
    {
        return [
            'YAML' => [self::TELL_TITLE, 'pages', 'Root'],
            'Fluid template' => [self::RENDER_TITLE, 'pages', '[Root: a;&lt;b&gt;;]'],
            'first attribute' => [self::COUNT_PAGE, 'pages', '4'],
            'second attribute' => [self::COUNT_RECORD, 'tt_content', '8'],
        ];
    }

    #[Test]
    #[DataProvider('messageDataProvider')]
    public function valueIsMessageWithoutField(string $identifier, string $table, string $expected): void
    {
        self::assertSame(
            ['isChanged' => false, 'text' => $expected],
            $this->getData($this->useButton($identifier, $table, 1))
        );
    }

    public static function accessDataProvider(): array
    {
        return [
            'editor' => [2, self::SHOUT, 'tt_content', 1, 200],
            'editor on a forbidden page' => [2, self::SHOUT, 'tt_content', 2, 403],
            'editor with a forbidden content type' => [2, self::SHOUT, 'tt_content', 3, 403],
            'editor without access to the table' => [3, self::SHOUT, 'tt_content', 1, 403],
            'editor without access to files' => [4, self::MEDIA, 'sys_file_metadata', 1, 403],
            'editor for pages' => [5, self::SHORT_TITLES, 'pages', 2, 200],
            'editor who can only see the page' => [5, self::SHORT_TITLES, 'pages', 3, 403],
            'editor for pages that can only be seen' => [5, self::SHORT_TITLES, 'pages', 6, 403],
            'editor for a translation' => [5, self::SHORT_TITLES, 'pages', 8, 200],
            'editor for a translation of a page that can only be seen' => [5, self::SHORT_TITLES, 'pages', 9, 403],
            'editor for a record on the root' => [2, self::SHOUT, 'tt_content', 4, 403],
            'record type without the field' => [1, 'highlevel-highlevel_test-shouttext', 'tt_content', 1, 403],
            'record type with the field' => [1, 'highlevel-highlevel_test-shouttext', 'tt_content', 3, 200],
            'read-only field' => [1, 'highlevel-highlevel_test-setwidth', 'sys_file_metadata', 30, 403],
            'editor for pages without access to the field' => [2, self::SHORT_TITLES, 'pages', 2, 403],
            'editor for files' => [5, self::MEDIA, 'sys_file_metadata', 1, 200],
            'editor with a different file mount' => [6, self::MEDIA, 'sys_file_metadata', 1, 403],
            'different table' => [1, self::SHOUT, 'pages', 1, 404],
            'unknown action' => [1, 'unknown', 'pages', 1, 404],
            'field button' => [1, 'mabolek-highleveltest-shout', 'tt_content', 1, 404],
            'file with another extension' => [1, self::MEDIA, 'sys_file_metadata', 13, 403],
        ];
    }

    #[Test]
    #[DataProvider('accessDataProvider')]
    public function accessIsChecked(int $user, string $identifier, string $table, int $uid, int $expectedStatus): void
    {
        self::assertSame($expectedStatus, $this->useButton($identifier, $table, $uid, user: $user)->getStatusCode());
    }

    #[Test]
    public function editorOnlyFindsPagesThatCanBeChanged(): void
    {
        self::assertSame(['Child of Events', 'Events', 'Root'], $this->findTitles(self::SHORT_TITLES, 'pages', '1', 5));
    }

    #[Test]
    public function editorCannotFindFilesOutsideOfFileMount(): void
    {
        self::assertSame(['one.txt', 'two.txt'], $this->findTitles(self::MEDIA, 'sys_file_metadata', '1:/sub/', 6));
        self::assertSame(403, $this->findRecords(self::MEDIA, 'sys_file_metadata', '1:/', 6)->getStatusCode());
    }

    #[Test]
    public function missingFileIsNotUsed(): void
    {
        unlink($this->instancePath . '/fileadmin/a.txt');

        $response = $this->useButton(self::MEDIA, 'sys_file_metadata', 10);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('The file does not exist anymore.', $this->getData($response)['message']);
        self::assertSame('', $this->getText('sys_file_metadata', 'alternative', 10));
    }

    #[Test]
    public function buttonIsAddedToFiles(): void
    {
        $this->logIn(1);

        $button = $this->getFileButton(1);

        self::assertInstanceOf(GenericButton::class, $button);
        self::assertStringContainsString('title="Describe"', $button->render());
        self::assertStringContainsString('data-highlevel-target="1:/wrong.txt"', $button->render());
        self::assertStringContainsString('data-highlevel-table="sys_file_metadata"', $button->render());
        self::assertSame('button-' . self::MEDIA, $button->getIcon()->getIdentifier());
        self::assertNull($this->getFileButton(22));
    }

    #[Test]
    public function buttonIsAddedToFolders(): void
    {
        $this->logIn(1);
        $folder = $this->get(ResourceFactory::class)->getFolderObjectFromCombinedIdentifier('1:/sub/');

        $button = $this->getMediaButton($folder);

        self::assertInstanceOf(GenericButton::class, $button);
        self::assertStringContainsString('data-highlevel-target="1:/sub/"', $button->render());
    }

    #[Test]
    public function buttonOfPageIsAlsoInList(): void
    {
        $this->logIn(1);

        self::assertInstanceOf(GenericButton::class, $this->getRecordButton('pages', 2, self::SHORT_TITLES));
    }

    #[Test]
    public function buttonIsNotAddedToFilesThatCannotBeChanged(): void
    {
        $this->logIn(4);

        self::assertNull($this->getFileButton(1));
    }

    #[Test]
    public function buttonIsAddedToRecords(): void
    {
        $this->logIn(2);

        self::assertInstanceOf(GenericButton::class, $this->getRecordButton('tt_content', 1, self::SHOUT));
        self::assertInstanceOf(GenericButton::class, $this->getRecordButton('tt_content', 1, self::COUNT_RECORD));
        self::assertNull($this->getRecordButton('tt_content', 2, self::SHOUT));
        self::assertNull($this->getRecordButton('pages', 2, self::SHOUT));
    }

    public static function menuDataProvider(): array
    {
        return [
            'page' => [
                1,
                'pages',
                '1',
                [
                    self::COUNT_PAGE,
                    self::CHECK_FILES,
                    self::SHORT_TITLES,
                    self::TELL_TITLE,
                    self::IMAGE_FOR_PAGE,
                    self::TEXT_FOR_PAGE,
                    self::RENDER_TITLE,
                ],
            ],
            'editor on a page that can be seen' => [5, 'pages', '6', []],
            'editor on a page that can be changed' => [
                5,
                'pages',
                '2',
                [self::COUNT_PAGE, self::SHORT_TITLES, self::TELL_TITLE, self::RENDER_TITLE],
            ],
            'root of the page tree' => [1, 'pages', '0', []],
            'folder' => [
                1,
                'sys_file',
                '1:/sub/',
                [self::MEDIA, self::FLAT_MEDIA, self::COPY, self::GENERATE, self::GREET],
            ],
            'editor in folder without access to metadata' => [7, 'sys_file', '1:/sub/', [self::GENERATE, self::GREET]],
            'editor in folder outside of file mount' => [6, 'sys_file', '1:/', []],
            'missing folder' => [1, 'sys_file', '1:/missing/', []],
            'file' => [1, 'sys_file', '1:/right.txt', [self::MEDIA, self::FLAT_MEDIA]],
            'file with another extension' => [1, 'sys_file', '1:/c.pdf', [self::FLAT_MEDIA]],
            'content element' => [
                1,
                'tt_content',
                '1',
                [self::COUNT_RECORD, self::CHECK_RECORD, self::CHECK_TEXT, self::SHOUT],
            ],
            'editor on a content element that cannot be changed' => [2, 'tt_content', '2', []],
            'editor on a file that can be changed' => [5, 'sys_file', '1:/right.txt', [self::MEDIA, self::FLAT_MEDIA]],
            'editor on a file without access to metadata' => [7, 'sys_file', '1:/right.txt', []],
        ];
    }

    #[Test]
    #[DataProvider('menuDataProvider')]
    public function itemsAreAddedToContextMenu(int $user, string $table, string $target, array $expected): void
    {
        $this->logIn($user);

        self::assertSame(
            ['delete', ...($expected === [] ? [] : ['highlevelDivider']), ...$expected],
            array_keys($this->getMenu($table, $target))
        );
    }

    #[Test]
    public function menuItemRunsJavaScript(): void
    {
        $this->logIn(1);

        $item = $this->getMenu('sys_file', '1:/sub/')[self::MEDIA];

        self::assertSame('Describe', $item['label']);
        self::assertSame('useMenuItem', $item['callbackAction']);
        self::assertSame('@mabolek/highlevel/button', $item['additionalAttributes']['data-callback-module']);
        self::assertSame(self::MEDIA, $item['additionalAttributes']['data-identifier']);
    }

    #[Test]
    public function menuItemCanBeDisabled(): void
    {
        $this->getConnectionPool()->getConnectionForTable('be_users')->update('be_users', [
            'TSconfig' => 'options.contextMenu.table.sys_file.tree.disableItems = ' . self::MEDIA,
        ], ['uid' => 1]);
        $this->logIn(1);

        self::assertArrayNotHasKey(self::MEDIA, $this->getMenu('sys_file', '1:/sub/'));
        self::assertArrayHasKey(self::FLAT_MEDIA, $this->getMenu('sys_file', '1:/sub/'));
    }

    private function getMenu(string $table, string $target): array
    {
        $provider = $this->get(MenuItems::class);
        $provider->setContext($table, $target, 'tree');

        self::assertTrue($provider->canHandle());

        return $provider->addItems(['delete' => []]);
    }

    private function getFileButton(int $uid): ?GenericButton
    {
        return $this->getMediaButton($this->get(ResourceFactory::class)->getFileObject($uid));
    }

    private function getMediaButton(ResourceInterface $resource): ?GenericButton
    {
        $event = new ProcessFileListActionsEvent(
            new ComponentGroup('primary'),
            new ComponentGroup('secondary'),
            $resource,
            $GLOBALS['TYPO3_REQUEST']
        );

        return $this->get(EventDispatcherInterface::class)->dispatch($event)->getAction(self::MEDIA);
    }

    private function getRecordButton(string $table, int $uid, string $identifier): ?GenericButton
    {
        $event = new ModifyRecordListRecordActionsEvent(
            new ComponentGroup('primary'),
            new ComponentGroup('secondary'),
            $this->get(RecordFactory::class)
                ->createFromDatabaseRow($table, BackendUtility::getRecord($table, $uid)),
            $this->get(DatabaseRecordList::class),
            $GLOBALS['TYPO3_REQUEST']
        );

        return $this->get(EventDispatcherInterface::class)->dispatch($event)->getAction($identifier);
    }

    /**
     * @return list<string>
     */
    private function findTitles(string $identifier, string $table, string $target, int $user = 1): array
    {
        $response = $this->findRecords($identifier, $table, $target, $user);
        $titles = array_column($this->getData($response)['records'], 'title');
        sort($titles);

        return $titles;
    }

    private function findRecords(string $identifier, string $table, string $target, int $user = 1): ResponseInterface
    {
        $request = $this->logIn($user)
            ->withParsedBody(['identifier' => $identifier, 'table' => $table, 'target' => $target]);

        return $this->get(ButtonController::class)->findRecords($request);
    }

    private function useButton(
        string $identifier,
        string $table,
        int $uid,
        array $input = [],
        int $user = 1,
    ): ResponseInterface {
        $request = $this->logIn($user)
            ->withParsedBody(['identifier' => $identifier, 'table' => $table, 'uid' => (string)$uid, ...$input]);

        return $this->get(ButtonController::class)->run($request);
    }

    private function logIn(int $user): ServerRequestInterface
    {
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.com/typo3/ajax/highlevel', 'POST'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams([]));
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)
            ->createFromUserPreferences($this->setUpBackendUser($user));

        return $GLOBALS['TYPO3_REQUEST'];
    }

    private function getData(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true);
    }

    private function getText(string $table, string $field, int $uid): string
    {
        return (string)BackendUtility::getRecord($table, $uid)[$field];
    }
}
