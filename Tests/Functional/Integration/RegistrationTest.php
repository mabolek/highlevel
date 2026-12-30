<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Integration;

use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use TYPO3\CMS\Backend\Routing\Router;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class RegistrationTest extends AbstractHighlevelTestCase
{
    public static function buttonDataProvider(): array
    {
        return [
            'PHP' => ['tt_content', 'header', 'mabolek-highleveltest-shout'],
            'YAML' => ['tt_content', 'header', 'highlevel-highlevel_test-steps'],
            'several fields (1)' => ['sys_file_metadata', 'alternative', 'highlevel-highlevel_test-describe'],
            'several fields (2)' => ['sys_file_reference', 'alternative', 'highlevel-highlevel_test-describe'],
            'field from setting' => ['pages', 'title', 'highlevel-highlevel_test-fromsetting'],
            'wildcard from setting' => ['tt_content', 'subheader', 'highlevel-highlevel_test-fromsetting'],
        ];
    }

    #[Test]
    #[DataProvider('buttonDataProvider')]
    public function buttonIsAddedToField(string $table, string $field, string $identifier): void
    {
        self::assertSame(
            ['renderType' => 'highlevelFieldButton', 'options' => ['identifier' => $identifier]],
            $GLOBALS['TCA'][$table]['columns'][$field]['config']['fieldControl'][$identifier]
        );
    }

    #[Test]
    #[TestWith(['tt_content', 'header', 'mabolek-highleveltest-wordcount'])]
    #[TestWith(['pages', 'title', 'mabolek-highleveltest-wordcount-1'])]
    #[TestWith(['tt_content', 'rowDescription', 'highlevel-highlevel_test-characters'])]
    public function informationIsAddedToField(string $table, string $field, string $identifier): void
    {
        self::assertSame(
            ['renderType' => 'highlevelFieldInformation', 'options' => ['identifier' => $identifier]],
            $GLOBALS['TCA'][$table]['columns'][$field]['config']['fieldInformation'][$identifier]
        );
    }

    #[Test]
    public function iconFilesAreRegistered(): void
    {
        $iconRegistry = $this->get(IconRegistry::class);

        self::assertTrue($iconRegistry->isRegistered('highlevel-highlevel_test-steps'));
        self::assertTrue($iconRegistry->isRegistered('highlevel-highleveltest_events'));
    }

    #[Test]
    #[TestWith(['ajax_highlevel_field_button'])]
    #[TestWith(['ajax_highlevel_field_information'])]
    public function ajaxRouteOnlyAcceptsPost(string $route): void
    {
        self::assertSame(['POST'], $this->get(Router::class)->getRoute($route)?->getMethods());
    }

    #[Test]
    public function contentElementsCanBeSelected(): void
    {
        $contentTypes = array_column($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'], 'value');

        self::assertContains('highleveltest_events', $contentTypes);
        self::assertContains('highleveltest_weather', $contentTypes);
        self::assertContains('highleveltest_splitnews', $contentTypes);
    }

    public static function inputFieldsDataProvider(): array
    {
        return [
            'with single view' => ['highleveltest_events', ['city', 'singleViewPage']],
            'from PHP' => ['highleveltest_weather', ['city']],
            'with pagination' => ['highleveltest_news', ['perPage']],
        ];
    }

    #[Test]
    #[DataProvider('inputFieldsDataProvider')]
    public function inputFieldsAreInFlexForm(string $contentType, array $expectedFields): void
    {
        $type = $GLOBALS['TCA']['tt_content']['types'][$contentType];
        $schema = $this->get(TcaSchemaFactory::class)->get('tt_content');
        $flexFormTools = $this->get(FlexFormTools::class);
        $identifier = $flexFormTools->getDataStructureIdentifier(
            $GLOBALS['TCA']['tt_content']['columns']['pi_flexform'],
            'tt_content',
            'pi_flexform',
            ['CType' => $contentType],
            $schema
        );
        $structure = $flexFormTools->parseDataStructureByIdentifier($identifier, $schema);

        self::assertStringContainsString('pi_flexform', $type['showitem']);
        self::assertSame($expectedFields, array_keys($structure['sheets']['sDEF']['ROOT']['el']));
    }

    #[Test]
    public function elementWithoutInputFieldsHasNoFlexForm(): void
    {
        self::assertStringNotContainsString(
            'pi_flexform',
            $GLOBALS['TCA']['tt_content']['types']['highleveltest_splitnews']['showitem']
        );
    }
}
