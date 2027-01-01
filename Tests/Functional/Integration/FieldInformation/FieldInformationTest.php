<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\FieldInformation\FieldInformationController;
use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Form\NodeFactory;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

final class FieldInformationTest extends AbstractHighlevelTestCase
{
    private const CHARACTERS = 'highlevel-highlevel_test-characters';
    private const WORDS = 'mabolek-highleveltest-wordcount';
    private const TEXT_FILE = 'highlevel-highlevel_test-textfile';
    private const HEADER = ['table' => 'tt_content', 'field' => 'header', 'uid' => '1'];
    private const METADATA = ['table' => 'sys_file_metadata', 'field' => 'alternative', 'uid' => '1'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Pages.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Users.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Content.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/Files.csv');
        $this->importCSVDataSet(dirname(__DIR__, 2) . '/Fixtures/Database/ManyFiles.csv');

        file_put_contents($this->instancePath . '/fileadmin/right.txt', 'right');
    }

    public static function valueDataProvider(): array
    {
        return [
            'YAML' => [self::CHARACTERS, self::HEADER + ['value' => 'Å lese'], '6'],
            'number from PHP' => [self::WORDS, self::HEADER + ['value' => 'two words'], '2'],
            'emptied field' => [self::CHARACTERS, self::HEADER + ['value' => ''], '0'],
            'field that is not sent has the stored text' => [self::CHARACTERS, self::HEADER, '8'],
            'new record' => [self::CHARACTERS, ['uid' => 'NEW123'] + self::HEADER, '0'],
            'file' => [self::TEXT_FILE, self::METADATA, 'right'],
        ];
    }

    #[Test]
    #[DataProvider('valueDataProvider')]
    public function valueIsReturned(string $identifier, array $input, string $expected): void
    {
        $response = $this->load($identifier, $input);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['value' => $expected], json_decode((string)$response->getBody(), true));
    }

    #[Test]
    public function informationCanStop(): void
    {
        $identifier = 'highlevel-highlevel_test-checkinformation';
        $quiet = $this->load($identifier, self::HEADER + ['value' => 'quiet']);
        $error = $this->load($identifier, self::HEADER + ['value' => 'error']);

        self::assertSame(200, $quiet->getStatusCode());
        self::assertTrue(json_decode((string)$quiet->getBody(), true)['isStopped']);
        self::assertSame(500, $error->getStatusCode());
        self::assertSame(['message' => 'Not like this.'], json_decode((string)$error->getBody(), true));
    }

    public static function accessDataProvider(): array
    {
        return [
            'editor' => [2, self::CHARACTERS, self::HEADER, 200],
            'editor on a forbidden page' => [2, self::CHARACTERS, ['uid' => '2'] + self::HEADER, 403],
            'editor without access to the table' => [3, self::CHARACTERS, self::HEADER, 403],
            'editor without access to the field' => [
                2,
                self::CHARACTERS,
                ['field' => 'rowDescription'] + self::HEADER,
                403,
            ],
            'different field' => [1, self::CHARACTERS, ['field' => 'subheader'] + self::HEADER, 404],
            'button' => [1, 'mabolek-highleveltest-shout', self::HEADER, 404],
        ];
    }

    #[Test]
    #[DataProvider('accessDataProvider')]
    public function accessIsChecked(int $userUid, string $identifier, array $target, int $expectedStatus): void
    {
        self::assertSame($expectedStatus, $this->load($identifier, $target, $userUid)->getStatusCode());
    }

    #[Test]
    public function placeForTextIsRendered(): void
    {
        $html = $this->render(self::WORDS, 'tt_content', 'header', '1');

        self::assertStringContainsString('Words &amp; More: <span>…</span>', $html);
        self::assertStringContainsString('data-identifier="' . self::WORDS . '"', $html);
        self::assertStringContainsString('data-element="data[tt_content][1][header]"', $html);
    }

    #[Test]
    public function nothingIsRenderedForOtherFiles(): void
    {
        self::assertNotSame('', $this->render(self::TEXT_FILE, 'sys_file_metadata', 'alternative', '1'));
        self::assertSame('', $this->render(self::TEXT_FILE, 'sys_file_metadata', 'alternative', '13'));
    }

    private function render(string $identifier, string $table, string $field, string $uid): string
    {
        $user = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($user);

        // Through the node of the core, which rejects most HTML tags
        return $this->get(NodeFactory::class)->create([
            'renderType' => 'fieldInformation',
            'tableName' => $table,
            'fieldName' => $field,
            'databaseRow' => ['uid' => $uid],
            'parameterArray' => ['itemFormElName' => 'data[' . $table . '][' . $uid . '][' . $field . ']'],
            'renderData' => ['fieldInformation' => array_intersect_key(
                $GLOBALS['TCA'][$table]['columns'][$field]['config']['fieldInformation'],
                [$identifier => true]
            )],
        ])->render()['html'];
    }

    private function load(string $identifier, array $input, int $userUid = 1): ResponseInterface
    {
        $user = $this->setUpBackendUser($userUid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($user);

        $request = (new ServerRequest('https://example.com/typo3/ajax/highlevel/field-information', 'POST'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams([]))
            ->withAttribute('backend.user', $user)
            ->withParsedBody(['identifier' => $identifier, ...$input]);
        $GLOBALS['TYPO3_REQUEST'] = $request;

        return $this->get(FieldInformationController::class)($request);
    }
}
