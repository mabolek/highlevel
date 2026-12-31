<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\Button;

use Mabolek\Highlevel\Integration\Button\ButtonController;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonController;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonRegistry;
use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Form\Event\CustomFileControlsEvent;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class SaveFileTest extends AbstractHighlevelTestCase
{
    private const GENERATE = 'highlevel-highlevel_test-generateinfolder';
    private const FOR_FIELD = 'highlevel-highlevel_test-imageforfield';
    private const FOR_RECORD = 'highlevel-highlevel_test-imageforrecord';
    private const IMAGE_FIELD = ['table' => 'tt_content', 'field' => 'image', 'uid' => '1'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Pages', 'Users', 'Content', 'Files', 'Buttons'] as $file) {
            $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/' . $file . '.csv');
        }

        // By default, users have all permissions, no matter what their groups say.
        $this->getConnectionPool()->getConnectionForTable('be_users')
            ->update('be_users', ['file_permissions' => ''], ['admin' => 0]);
        $this->getConnectionPool()->getConnectionForTable('be_groups')->update('be_groups', [
            'file_permissions' => 'readFolder,readFile,writeFolder,addFolder,writeFile,addFile',
        ], ['uid' => 5]);

        foreach (['photos', 'sub'] as $folder) {
            GeneralUtility::rmdir($this->instancePath . '/fileadmin/' . $folder, true);
        }

        GeneralUtility::mkdir_deep($this->instancePath . '/fileadmin/sub');
        file_put_contents($this->instancePath . '/fileadmin/picture.png', self::createImage(40, 20));
        Service::answer('/photo', self::createImage(4, 4));
        Service::answer('/images', static fn(array $query, string $body): array => [
            'image' => ['data' => base64_encode(self::createImage(4, 4)), 'description' => $body],
        ]);
    }

    #[Test]
    public function fileIsGeneratedInFolder(): void
    {
        $data = $this->getData($this->findRecords(self::GENERATE, 'sys_file', '1:/sub/'));

        self::assertSame(['1:/sub/'], array_column($data['records'], 'uid'));
        self::assertSame(['prompt', 'size', 'count', 'draft'], array_column($data['fields'], 'name'));
        self::assertSame('What should be in it?', $data['fields'][0]['description']);
        self::assertSame(
            [['value' => 'small', 'label' => 'S'], ['value' => 'large', 'label' => 'L']],
            $data['fields'][1]['options']
        );
        self::assertSame(['', 'small', 2, false], array_column($data['fields'], 'default'));
        self::assertSame([true, false, false, false], array_column($data['fields'], 'isRequired'));
        self::assertSame([], Service::$requests);

        $response = $this->useButton(self::GENERATE, 'sys_file', '1:/sub/', [
            'prompt' => ' A cat. On a "sofa"/../ ',
            'size' => 'large',
            'count' => '3',
            'draft' => '1',
        ]);

        self::assertSame(['isChanged' => true, 'text' => 'A-cat-On-a-sofa.png'], $this->getData($response));

        $metadata = $this->getFile('1:/sub/A-cat-On-a-sofa.png')->getMetaData()->get();
        self::assertSame('AI', $metadata['creator']);
        self::assertSame(
            ['prompt' => 'A cat. On a "sofa"/../', 'size' => 'large', 'count' => 3, 'draft' => true],
            json_decode($metadata['alternative'], true)
        );
    }

    #[Test]
    public function invalidInputIsReplacedWithDefault(): void
    {
        $this->useButton(
            self::GENERATE,
            'sys_file',
            '1:/sub/',
            ['prompt' => 'cat', 'size' => 'huge', 'count' => '', 'draft' => ['x']]
        );

        self::assertSame(
            ['prompt' => 'cat', 'size' => 'small', 'count' => 0, 'draft' => false],
            json_decode($this->getFile('1:/sub/cat.png')->getMetaData()->get()['alternative'], true)
        );
    }

    #[Test]
    public function existingFileIsNotReplaced(): void
    {
        $this->useButton(self::GENERATE, 'sys_file', '1:/sub/', ['prompt' => 'cat']);

        self::assertSame(
            'cat_01.png',
            $this->getData($this->useButton(self::GENERATE, 'sys_file', '1:/sub/', ['prompt' => 'cat']))['text']
        );
    }

    #[Test]
    public function folderButtonCanShowMessage(): void
    {
        self::assertSame(
            ['isChanged' => false, 'text' => 'en'],
            $this->getData($this->useButton('highlevel-highlevel_test-greetfolder', 'sys_file', '1:/sub/'))
        );
    }

    public static function folderDataProvider(): array
    {
        return [
            'editor' => [6, '1:/sub/', 200],
            'editor outside of file mount' => [6, '1:/', 403],
            'editor who can only read' => [2, '1:/sub/', 403],
            'editor without file mount' => [4, '1:/sub/', 403],
            'missing folder' => [1, '1:/missing/', 403],
        ];
    }

    #[Test]
    #[DataProvider('folderDataProvider')]
    public function folderPermissionsAreChecked(int $user, string $folder, int $expectedStatus): void
    {
        self::assertSame(
            $expectedStatus,
            $this->findRecords(self::GENERATE, 'sys_file', $folder, $user)->getStatusCode()
        );
        self::assertSame(
            $expectedStatus,
            $this->useButton(self::GENERATE, 'sys_file', $folder, ['prompt' => 'x'], $user)->getStatusCode()
        );
        self::assertCount($expectedStatus === 200 ? 1 : 0, Service::$requests);
    }

    #[Test]
    public function serviceIsNotUsedIfFileCannotBeSaved(): void
    {
        $response = $this->clickInForm(['query' => 'https://service.example.com/photo'], 2);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function fileForFieldIsSavedInNewFolder(): void
    {
        $response = $this->clickInForm(['query' => 'https://service.example.com/photo']);
        $file = $this->getFile('1:/photos/new/photo.png');

        self::assertSame(['file' => $file->getUid()], $this->getData($response));
        self::assertSame(self::createImage(4, 4), $file->getContents());
    }

    #[Test]
    public function onlyWebAddressesCanBeDownloaded(): void
    {
        $response = $this->clickInForm(['query' => 'file:///etc/passwd']);

        self::assertSame(
            'Only addresses with http or https can be downloaded.',
            $this->getData($response)['message']
        );
    }

    #[Test]
    public function errorOfDownloadIsShown(): void
    {
        self::assertSame(
            'The service answered with status 404.',
            $this->getData($this->clickInForm(['query' => 'https://service.example.com/missing']))['message']
        );
    }

    #[Test]
    public function dangerousFileIsNotSaved(): void
    {
        Service::answer('/php', '<?php echo 1;');

        $response = $this->clickInForm(['query' => 'https://service.example.com/php']);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame([], glob($this->instancePath . '/fileadmin/photos/new/*'));
    }

    #[Test]
    public function fileOfWrongTypeIsNotAdded(): void
    {
        Service::answer('/text', 'Just some text');

        self::assertStringContainsString(
            'the field does not allow this type of file',
            $this->getData($this->clickInForm(['query' => 'https://service.example.com/text']))['message']
        );
        self::assertFileExists($this->instancePath . '/fileadmin/photos/new/photo.txt');
    }

    #[Test]
    public function buttonIsAddedToFormField(): void
    {
        $this->logIn(1);
        $configuration = $GLOBALS['TCA']['tt_content']['columns']['image']['config'];
        $event = $this->get(EventDispatcherInterface::class)->dispatch(new CustomFileControlsEvent(
            ['javaScriptModules' => []],
            'tt_content',
            'image',
            ['uid' => 1],
            $configuration,
            'data-2-tt_content-1-image',
            'data[tt_content][1][image]'
        ));

        self::assertStringContainsString('Get Image', $event->getControls()[self::FOR_FIELD]);
        self::assertStringContainsString(
            'data-object-group="data-2-tt_content-1-image-sys_file_reference"',
            $event->getControls()[self::FOR_FIELD]
        );
        self::assertStringContainsString('&quot;name&quot;:&quot;query&quot;', $event->getControls()[self::FOR_FIELD]);
        self::assertCount(1, $event->getResultArray()['javaScriptModules']);
    }

    #[Test]
    public function buttonIsNotAddedToReadOnlyField(): void
    {
        $this->logIn(1);
        $configuration = ['readOnly' => true] + $GLOBALS['TCA']['tt_content']['columns']['image']['config'];
        $event = $this->get(EventDispatcherInterface::class)
            ->dispatch(new CustomFileControlsEvent([], 'tt_content', 'image', ['uid' => 1], $configuration, 'a', 'b'));

        self::assertSame([], $event->getControls());
    }

    #[Test]
    public function fileIsAddedToRecordAfterExistingOnes(): void
    {
        $data = $this->getData($this->findRecords(self::FOR_RECORD, 'pages', '2'));
        self::assertSame([false], array_column($data['records'], 'isFilled'));

        self::assertSame(
            ['isChanged' => true, 'text' => '2.png'],
            $this->getData($this->useButton(self::FOR_RECORD, 'pages', '2'))
        );
        $this->useButton(self::FOR_RECORD, 'pages', '2');

        $references = $this->getConnectionPool()->getConnectionForTable('sys_file_reference')->select(
            ['uid_local', 'pid'],
            'sys_file_reference',
            ['uid_foreign' => 2, 'tablenames' => 'pages', 'fieldname' => 'media', 'deleted' => 0],
            orderBy: ['sorting_foreign' => 'ASC']
        )->fetchAllAssociative();

        self::assertSame(
            [
                ['uid_local' => $this->getFile('1:/photos/2.png')->getUid(), 'pid' => 2],
                ['uid_local' => $this->getFile('1:/photos/2_01.png')->getUid(), 'pid' => 2],
            ],
            $references
        );

        $data = $this->getData($this->findRecords(self::FOR_RECORD, 'pages', '2'));
        self::assertSame([true], array_column($data['records'], 'isFilled'));
        self::assertSame([''], array_column($data['records'], 'text'));

        $this->useButton(self::FOR_RECORD, 'pages', '2', onlyEmpty: '1');
        self::assertCount(2, Service::$requests);
    }

    #[Test]
    public function fileIsNotCreatedIfFieldIsFull(): void
    {
        $GLOBALS['TCA']['pages']['columns']['media']['config']['maxitems'] = 1;
        $this->get(\TYPO3\CMS\Core\Schema\TcaSchemaFactory::class)->rebuild($GLOBALS['TCA']);

        $this->useButton(self::FOR_RECORD, 'pages', '2');
        $response = $this->useButton(self::FOR_RECORD, 'pages', '2');

        self::assertSame('The field cannot have more files.', $this->getData($response)['message']);
        self::assertCount(1, Service::$requests);
    }

    #[Test]
    public function editorNeedsAccessToFileReferences(): void
    {
        $this->getConnectionPool()->getConnectionForTable('be_groups')->update('be_groups', [
            'non_exclude_fields' => 'pages:media',
        ], ['uid' => 4]);

        self::assertSame(403, $this->useButton(self::FOR_RECORD, 'pages', '2', user: 5)->getStatusCode());
    }

    #[Test]
    public function textIsNotAddedToFieldWithFiles(): void
    {
        $response = $this->useButton('highlevel-highlevel_test-textforfiles', 'pages', '2');

        self::assertSame('This field needs a file, but got a text.', $this->getData($response)['message']);
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function copyDataProvider(): array
    {
        return [
            'other format' => ['smallcopy', 'small.jpg', IMAGETYPE_JPEG],
            'without format' => ['sameformat', 'same.png', IMAGETYPE_PNG],
        ];
    }

    #[Test]
    #[DataProvider('copyDataProvider')]
    public function copyIsResizedAndSavedNextToFile(string $button, string $name, int $type): void
    {
        $this->skipWithoutImageProcessing();

        $response = $this->useButton('highlevel-highlevel_test-' . $button, 'sys_file_metadata', '30');

        self::assertSame(['isChanged' => true, 'text' => $name], $this->getData($response));

        $size = getimagesizefromstring($this->getFile('1:/' . $name)->getContents());
        self::assertIsArray($size);
        self::assertSame([10, 5, $type], array_slice($size, 0, 3));
    }

    #[Test]
    public function fileFieldsAreNotForCommandLine(): void
    {
        self::assertSame(['tt_content.image'], $this->get(FieldButtonRegistry::class)->getTargets(self::FOR_FIELD));
        self::assertNotSame([], $this->get(FieldButtonRegistry::class)->get(self::FOR_FIELD)['fields']);
    }

    #[Test]
    public function serviceIsNotAskedIfFileCannotBeSaved(): void
    {
        GeneralUtility::mkdir_deep($this->instancePath . '/fileadmin/photos/new');
        $this->getConnectionPool()->getConnectionForTable('be_groups')
            ->update('be_groups', ['file_permissions' => 'readFolder,readFile'], ['uid' => 1]);

        $response = $this->clickInForm(['query' => 'https://service.example.com/photo'], 2);

        self::assertSame('You cannot add files to the folder "new".', $this->getData($response)['message']);
        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function requiredInputIsChecked(): void
    {
        $response = $this->useButton(self::GENERATE, 'sys_file', '1:/sub/', ['prompt' => ' ', 'size' => 'large']);

        self::assertSame('"Prompt" is required.', $this->getData($response)['message']);
        self::assertSame('"Query" is required.', $this->getData($this->clickInForm([]))['message']);
        self::assertSame([], Service::$requests);
    }

    private function getFile(string $identifier): File
    {
        $file = $this->get(ResourceFactory::class)->getFileObjectFromCombinedIdentifier($identifier);
        self::assertInstanceOf(File::class, $file, $identifier);

        return $file;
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
        string $uid,
        array $input = [],
        int $user = 1,
        string $onlyEmpty = '0',
    ): ResponseInterface {
        $request = $this->logIn($user)->withParsedBody([
            'identifier' => $identifier,
            'table' => $table,
            'uid' => $uid,
            'onlyEmpty' => $onlyEmpty,
            'input' => $input,
        ]);

        return $this->get(ButtonController::class)->run($request);
    }

    private function clickInForm(array $input, int $user = 1): ResponseInterface
    {
        if ($user !== 1) {
            $this->getConnectionPool()->getConnectionForTable('be_groups')->update('be_groups', [
                'non_exclude_fields' => 'tt_content:image',
            ], ['uid' => 1]);
        }

        $request = $this->logIn($user)
            ->withParsedBody(['identifier' => self::FOR_FIELD, 'input' => $input, ...self::IMAGE_FIELD]);

        return $this->get(FieldButtonController::class)($request);
    }

    private function logIn(int $user): ServerRequest
    {
        $request = (new ServerRequest('https://example.com/typo3/ajax/highlevel', 'POST'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams([]));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)
            ->createFromUserPreferences($this->setUpBackendUser($user));

        return $request;
    }

    private function getData(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true);
    }

    private static function createImage(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        self::assertInstanceOf(\GdImage::class, $image);
        ob_start();
        imagepng($image);

        return (string)ob_get_clean();
    }
}
