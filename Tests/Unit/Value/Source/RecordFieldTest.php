<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value\Source;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\Source\RecordField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class RecordFieldTest extends UnitTestCase
{
    #[Test]
    public function returnsFieldInAllContexts(): void
    {
        $record = ['uid' => 1, 'bodytext' => 'Text', 'subheader' => null];
        $request = new ServerRequest();
        $fieldContext = new FieldContext('tt_content', 'header', '1', 'Header', $record, $request);

        self::assertSame('Text', (new RecordField('bodytext'))->resolve($fieldContext));
        self::assertSame('Text', (new RecordField('bodytext'))->getCacheKeyPart($fieldContext));
        self::assertSame('1', (new RecordField('uid'))->resolve($fieldContext));
        self::assertSame('', (new RecordField('subheader'))->resolve($fieldContext));
        self::assertSame(
            'Text',
            (new RecordField('bodytext'))->resolve(new ContentElementContext('tt_content', $record, $request, []))
        );
    }

    public static function errorDataProvider(): array
    {
        return [
            'new record' => [[], 'Save the record before using this button.'],
            'unknown field' => [['uid' => 1], 'Records in tt_content have no field "bodytext".'],
        ];
    }

    #[Test]
    #[DataProvider('errorDataProvider')]
    public function missingFieldThrowsException(array $record, string $expectedMessage): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        (new RecordField('bodytext'))->resolve(
            new FieldContext('tt_content', 'header', '1', '', $record, new ServerRequest())
        );
    }
}
