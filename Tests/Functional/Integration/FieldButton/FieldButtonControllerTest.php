<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\FieldButton;

use Mabolek\Highlevel\Integration\FieldButton\FieldButtonController;
use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Mabolek\HighlevelTest\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\ClassLoadingInformation;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class FieldButtonControllerTest extends AbstractHighlevelTestCase
{
    private const SHOUT = 'mabolek-highleveltest-shout';
    private const FILE_INFORMATION = 'mabolek-highleveltest-fileinformation';
    private const STEPS = 'highlevel-highlevel_test-steps';
    private const DESCRIBE = 'highlevel-highlevel_test-describe';
    private const SUMMARIZE = 'highlevel-highlevel_test-summarize';
    private const HEADER = ['table' => 'tt_content', 'field' => 'header', 'uid' => '1'];
    private const METADATA = ['table' => 'sys_file_metadata', 'field' => 'alternative', 'uid' => '1'];
    private const REFERENCE = ['table' => 'sys_file_reference', 'field' => 'alternative', 'uid' => '1'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Pages.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Users.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Content.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Files.csv');

        file_put_contents($this->instancePath . '/fileadmin/right.txt', 'right');
        file_put_contents($this->instancePath . '/fileadmin/wrong.txt', 'wrong');
    }

    #[Test]
    public function phpButtonReturnsNewValue(): void
    {
        $response = $this->click(self::SHOUT, self::HEADER, 'hello');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('HELLO!', $this->getValue($response));
    }

    #[Test]
    public function yamlButtonRunsSteps(): void
    {
        $response = $this->click(self::STEPS, self::HEADER, ' <b>hello</b> world ');

        self::assertSame('HELLO WORLD!!', $this->getValue($response));
    }

    #[Test]
    public function buttonWithFieldsFromSettingCanBeUsed(): void
    {
        $response = $this->click(
            'highlevel-highlevel_test-fromsetting',
            ['table' => 'pages', 'field' => 'title', 'uid' => '2'],
            'Title'
        );

        self::assertSame('[Title]', $this->getValue($response));
    }

    /**
     * The UID of the metadata record is the UID of a different file.
     */
    #[Test]
    public function fileOfMetadataIsNotConfusedWithFileOfSameUid(): void
    {
        self::assertSame(
            'right.txt|sys_file_metadata|1|current|secret-key',
            $this->getValue($this->click(self::FILE_INFORMATION, self::METADATA, 'current'))
        );
    }

    #[Test]
    public function fileOfReferenceIsFound(): void
    {
        self::assertSame(
            'right.txt|sys_file_reference|1|current|secret-key',
            $this->getValue($this->click(self::FILE_INFORMATION, self::REFERENCE, 'current'))
        );
    }

    #[Test]
    public function namedValueCanUseRecordAndLanguage(): void
    {
        $this->writeSite();
        Service::answer('/summarize', static fn(array $query): array => ['text' => implode('|', $query)]);

        $response = $this->click(self::SUMMARIZE, ['field' => 'subheader'] + self::HEADER);

        self::assertSame('Editable|de', $this->getValue($response));
        self::assertSame(['secret-key'], Service::$apiKeys);
    }

    #[Test]
    public function addressOfServiceIsNotShown(): void
    {
        $this->writeSite();
        Service::$isDown = true;

        $response = $this->click(self::SUMMARIZE, ['field' => 'subheader'] + self::HEADER);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('The service could not be reached.', $this->getMessage($response));
    }

    #[Test]
    #[TestWith(['client'])]
    #[TestWith(['code'])]
    public function technicalMessageIsNotShown(string $value): void
    {
        $response = $this->click('mabolek-highleveltest-broken', self::HEADER, $value);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('Something went wrong. The reason is in the TYPO3 log.', $this->getMessage($response));
    }

    #[Test]
    public function newRecordCanUseText(): void
    {
        $response = $this->click(self::SHOUT, ['uid' => 'NEW123'] + self::HEADER, 'hello');

        self::assertSame('HELLO!', $this->getValue($response));
    }

    #[Test]
    public function newRecordCannotUseFile(): void
    {
        $response = $this->click(self::FILE_INFORMATION, ['uid' => 'NEW123'] + self::REFERENCE);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('Save the record first.', $this->getMessage($response));
    }

    #[Test]
    public function serviceReceivesFileAndKey(): void
    {
        Service::answer(
            '/describe',
            static fn(array $query, string $body): array => ['text' => json_decode($body, true)['image']]
        );

        self::assertSame(base64_encode('right'), $this->getValue($this->click(self::DESCRIBE, self::METADATA)));
        self::assertSame(['POST /describe'], Service::$requests);
        self::assertSame(['secret-key'], Service::$apiKeys);
    }

    #[Test]
    public function otherFilesAreRejected(): void
    {
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/ManyFiles.csv');

        $response = $this->click(self::DESCRIBE, ['uid' => '13'] + self::METADATA);

        self::assertSame('This only works with these files: txt.', $this->getMessage($response));
        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function messagesAreInLanguageOfUser(): void
    {
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/ManyFiles.csv');
        $this->getConnectionPool()->getConnectionForTable('be_users')
            ->update('be_users', ['lang' => 'de'], ['uid' => 1]);
        Service::answer('/describe', ['error' => 'No credits'], 422);

        $messages = array_map(fn(ResponseInterface $response): string => $this->getMessage($response), [
            $this->click(self::DESCRIBE, self::METADATA),
            $this->click(self::DESCRIBE, ['uid' => '13'] + self::METADATA),
            $this->click('mabolek-highleveltest-broken', self::HEADER, 'client'),
            $this->click('mabolek-highleveltest-broken', self::HEADER, 'label'),
        ]);

        self::assertSame([
            'No credits (Status 422)',
            'Das geht nur mit diesen Dateien: txt.',
            'Fehler, siehe Log.',
            'Heute nicht.',
        ], $messages);
    }

    #[Test]
    public function errorOfServiceIsShownAndNotCached(): void
    {
        Service::answer('/describe', ['error' => 'No credits'], 422);
        $response = $this->click(self::DESCRIBE, self::METADATA);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('The service answered with status 422: No credits', $this->getMessage($response));

        Service::answer('/describe', ['text' => 'A picture']);

        self::assertSame('A picture', $this->getValue($this->click(self::DESCRIBE, self::METADATA)));
    }

    #[Test]
    public function sameFileSharesCachedResult(): void
    {
        Service::answer('/describe', ['text' => 'A picture']);

        $this->click(self::DESCRIBE, self::METADATA);
        $this->click(self::DESCRIBE, self::REFERENCE);

        self::assertCount(1, Service::$requests);
    }

    #[Test]
    public function replacedFileDoesNotUseCachedResult(): void
    {
        Service::answer('/describe', ['text' => 'A picture']);
        $this->click(self::DESCRIBE, self::METADATA);

        $this->getConnectionPool()
            ->getConnectionForTable('sys_file')
            ->update('sys_file', ['sha1' => sha1('new')], ['uid' => 7]);
        $this->click(self::DESCRIBE, self::REFERENCE);

        self::assertCount(2, Service::$requests);
    }

    #[Test]
    public function buttonCanStop(): void
    {
        $button = 'highlevel-highlevel_test-check';
        $target = ['table' => 'tt_content', 'field' => 'header', 'uid' => '1'];

        self::assertSame('Editable!', $this->getValue($this->click($button, $target, 'Editable')));

        $this->getConnectionPool()->getConnectionForTable('tt_content')
            ->update('tt_content', ['header' => 'quiet'], ['uid' => 1]);
        $response = $this->click($button, $target);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['isStopped' => true, 'message' => 'There is nothing to do.'],
            json_decode((string)$response->getBody(), true)
        );

        foreach (['error' => 'Not like this.', 'label' => 'Stopped.'] as $header => $message) {
            $this->getConnectionPool()->getConnectionForTable('tt_content')
                ->update('tt_content', ['header' => $header], ['uid' => 1]);
            $response = $this->click($button, $target);

            self::assertSame(500, $response->getStatusCode());
            self::assertSame($message, $this->getMessage($response));
        }
    }

    public static function accessDataProvider(): array
    {
        return [
            'editor' => [2, self::SHOUT, self::HEADER, 200],
            'editor on a forbidden page' => [2, self::SHOUT, ['uid' => '2'] + self::HEADER, 403],
            'editor without access to the table' => [3, self::SHOUT, self::HEADER, 403],
            'editor without access to the field' => [
                2,
                'highlevel-highlevel_test-fromsetting',
                ['field' => 'subheader'] + self::HEADER,
                403,
            ],
            'editor with access to files' => [2, self::FILE_INFORMATION, self::METADATA, 200],
            'editor without access to files' => [4, self::FILE_INFORMATION, self::METADATA, 403],
            'unknown button' => [1, 'unknown', self::HEADER, 404],
            'button of a different field' => [1, self::SHOUT, ['field' => 'bodytext'] + self::HEADER, 404],
            'button of a different table' => [
                1,
                self::SHOUT,
                ['table' => 'be_users', 'field' => 'password', 'uid' => '1'],
                404,
            ],
        ];
    }

    #[Test]
    #[DataProvider('accessDataProvider')]
    public function accessIsChecked(int $userUid, string $button, array $target, int $expectedStatus): void
    {
        self::assertSame($expectedStatus, $this->click($button, $target, 'x', $userUid)->getStatusCode());
    }

    #[Test]
    public function fileContentIsNotSentWithoutAccess(): void
    {
        Service::answer('/describe', ['text' => 'A picture']);

        $this->click(self::DESCRIBE, self::METADATA, userUid: 4);

        self::assertSame([], Service::$requests);
    }

    #[Test]
    public function cachedResultIsNotReturnedWithoutAccess(): void
    {
        Service::answer('/describe', ['text' => 'A picture']);
        $this->click(self::DESCRIBE, self::METADATA);

        self::assertSame(403, $this->click(self::DESCRIBE, self::METADATA, userUid: 4)->getStatusCode());
    }

    #[Test]
    public function incompleteRequestIsRejected(): void
    {
        self::assertSame(404, $this->click('', [])->getStatusCode());
    }

    private function writeSite(): void
    {
        $path = $this->instancePath . '/typo3conf/sites/test';
        GeneralUtility::mkdir_deep($path);
        file_put_contents($path . '/config.yaml', Yaml::dump([
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [['languageId' => 0, 'title' => 'German', 'locale' => 'de_DE.UTF-8', 'base' => '/']],
        ], 10));
        $this->get(CacheManager::class)->flushCaches();
    }

    private function click(string $button, array $target, string $value = '', int $userUid = 1): ResponseInterface
    {
        // Every click is a new request, so files and permissions from the previous one must not be available.
        $container = Bootstrap::init(ClassLoadingInformation::getClassLoader());
        ob_end_clean();
        $user = $this->setUpBackendUser($userUid);
        $GLOBALS['LANG'] = $container->get(LanguageServiceFactory::class)->createFromUserPreferences($user);

        $request = (new ServerRequest('https://example.com/typo3/ajax/highlevel/field-button', 'POST'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams([]))
            ->withAttribute('backend.user', $user)
            ->withParsedBody(['identifier' => $button, 'value' => $value, ...$target]);
        $GLOBALS['TYPO3_REQUEST'] = $request;

        return $container->get(FieldButtonController::class)($request);
    }

    private function getValue(ResponseInterface $response): string
    {
        return json_decode((string)$response->getBody(), true)['value'] ?? 'No value: ' . $response->getBody();
    }

    private function getMessage(ResponseInterface $response): string
    {
        return json_decode((string)$response->getBody(), true)['message'];
    }
}
