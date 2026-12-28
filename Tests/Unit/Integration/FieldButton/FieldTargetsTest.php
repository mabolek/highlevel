<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Integration\FieldButton;

use Mabolek\Highlevel\Integration\FieldButton\FieldTargets;
use Mabolek\Highlevel\Settings\ExtensionSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class FieldTargetsTest extends UnitTestCase
{
    private const TCA = [
        'pages' => [
            'columns' => [
                'title' => ['config' => ['type' => 'input']],
                'hidden' => ['config' => ['type' => 'check']],
            ],
        ],
        'tt_content' => [
            'columns' => [
                'title' => ['config' => ['type' => 'input', 'readOnly' => true]],
                'header' => ['config' => ['type' => 'input']],
                'bodytext' => ['config' => ['type' => 'text', 'enableRichtext' => true]],
                'table_caption' => ['config' => ['type' => 'text']],
            ],
        ],
    ];

    public static function targetsDataProvider(): array
    {
        return [
            'one field' => [['tt_content.header'], ['tt_content.header']],
            'several fields' => [['tt_content.header', 'pages.title'], ['tt_content.header', 'pages.title']],
            'unknown fields and tables are ignored' => [['tt_content.unknown', 'unknown.title'], []],
            'named fields can have any type' => [['pages.hidden'], ['pages.hidden']],
            'all fields of a table' => [['tt_content.*'], ['tt_content.header', 'tt_content.table_caption']],
            'field in all tables' => [['*.title'], ['pages.title']],
            'everything' => [['*.*'], ['pages.title', 'tt_content.header', 'tt_content.table_caption']],
        ];
    }

    #[Test]
    #[DataProvider('targetsDataProvider')]
    public function targetsAreResolved(array $fields, array $expected): void
    {
        self::assertSame($expected, $this->resolve(['fields' => $fields, 'setting' => [], 'label' => 'Test']));
    }

    #[Test]
    public function targetsCanComeFromSetting(): void
    {
        self::assertSame(
            ['pages.title', 'tt_content.header'],
            $this->resolve(
                ['fields' => [], 'setting' => ['my_extension', 'fields'], 'label' => 'Test'],
                ' pages.title, , tt_content.header '
            )
        );
    }

    public static function invalidTargetDataProvider(): array
    {
        return ['colon' => ['pages:title'], 'no field' => ['pages'], 'part of a name' => ['pages.ti*']];
    }

    #[Test]
    #[DataProvider('invalidTargetDataProvider')]
    public function invalidTargetThrowsException(string $target): void
    {
        $this->expectExceptionCode(1767267801);

        $this->resolve(['fields' => [$target], 'setting' => [], 'label' => 'Test']);
    }

    private function resolve(array $button, string $setting = ''): array
    {
        $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturn($setting);

        $subject = new FieldTargets(new ExtensionSettings($extensionConfiguration));

        return array_map(
            static fn(array $target): string => implode('.', $target),
            iterator_to_array($subject->resolve($button, self::TCA), false)
        );
    }
}
