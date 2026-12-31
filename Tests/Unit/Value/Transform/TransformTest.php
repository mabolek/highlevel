<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value\Transform;

use Mabolek\Highlevel\Tests\Unit\Value\ContextTestTrait;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Transform\Base64Decode;
use Mabolek\Highlevel\Value\Transform\Base64Encode;
use Mabolek\Highlevel\Value\Transform\Bytes;
use Mabolek\Highlevel\Value\Transform\ChangeCase;
use Mabolek\Highlevel\Value\Transform\Crop;
use Mabolek\Highlevel\Value\Transform\CropHtml;
use Mabolek\Highlevel\Value\Transform\Date;
use Mabolek\Highlevel\Value\Transform\Hash;
use Mabolek\Highlevel\Value\Transform\HtmlSpecialChars;
use Mabolek\Highlevel\Value\Transform\IfEmpty;
use Mabolek\Highlevel\Value\Transform\Integer;
use Mabolek\Highlevel\Value\Transform\Length;
use Mabolek\Highlevel\Value\Transform\ListItem;
use Mabolek\Highlevel\Value\Transform\Nl2Br;
use Mabolek\Highlevel\Value\Transform\NumberFormat;
use Mabolek\Highlevel\Value\Transform\Option\LetterCase;
use Mabolek\Highlevel\Value\Transform\Option\PadSide;
use Mabolek\Highlevel\Value\Transform\Option\RoundingMode;
use Mabolek\Highlevel\Value\Transform\Pad;
use Mabolek\Highlevel\Value\Transform\Replace;
use Mabolek\Highlevel\Value\Transform\Round;
use Mabolek\Highlevel\Value\Transform\StripHtml;
use Mabolek\Highlevel\Value\Transform\Substring;
use Mabolek\Highlevel\Value\Transform\Timestamp;
use Mabolek\Highlevel\Value\Transform\Trim;
use Mabolek\Highlevel\Value\Transform\UrlEncode;
use Mabolek\Highlevel\Value\Transform\Wrap;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Html\HtmlCropper;
use TYPO3\CMS\Core\Text\TextCropper;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TransformTest extends UnitTestCase
{
    use ContextTestTrait;

    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Oslo');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    public static function transformDataProvider(): iterable
    {
        $textCropper = new TextCropper();
        $htmlCropper = new HtmlCropper(new NullLogger());
        $field = new FieldValue();
        $html = 'Ærlig <a href="/Path">tekst</a>';

        yield 'Base64Encode' => [new Base64Encode('æ'), 'w6Y='];
        yield 'Bytes' => [new Bytes('1572864'), '1.50 Mi'];
        yield 'Bytes with own labels' => [new Bytes('2000', ' B| kB', 1000, 0), '2 kB'];
        yield 'upper' => [new ChangeCase($html, LetterCase::Upper), 'ÆRLIG <a href="/Path">TEKST</a>'];
        yield 'lower' => [new ChangeCase('ÆRLIG', LetterCase::Lower), 'ærlig'];
        yield 'capitalize' => [new ChangeCase('ærlig tekst', LetterCase::Capitalize), 'Ærlig Tekst'];
        yield 'upperFirst' => [new ChangeCase('ærlig tekst', LetterCase::UpperFirst), 'Ærlig tekst'];
        yield 'lowerFirst' => [new ChangeCase('ÆRLIG', LetterCase::LowerFirst), 'æRLIG'];
        yield 'upperCamelCase' => [new ChangeCase('my_extension', LetterCase::UpperCamelCase), 'MyExtension'];
        yield 'lowerCamelCase' => [new ChangeCase('my_extension', LetterCase::LowerCamelCase), 'myExtension'];
        yield 'less than is not a tag' => [new ChangeCase('5 < 6 apples', LetterCase::Upper), '5 < 6 APPLES'];
        yield 'Crop' => [new Crop($textCropper, 'Å lese en bok', 11), 'Å lese en…'];
        yield 'Crop at word' => [new Crop($textCropper, 'Å lese en bok', 8), 'Å lese…'];
        yield 'Crop in word' => [new Crop($textCropper, 'Å lese en bok', 8, '', false), 'Å lese e'];
        yield 'Crop is not needed' => [new Crop($textCropper, 'Å lese', 6), 'Å lese'];
        yield 'Crop with value' => [new Crop($textCropper, 'Å lese en bok', new Integer('8')), 'Å lese…'];
        yield 'CropHtml' => [new CropHtml($htmlCropper, '<p>Å <b>lese en</b> bok</p>', 6), '<p>Å <b>lese…</b></p>'];
        yield 'Date' => [new Date('2026-12-30 14:05', 'd.m.Y H:i'), '30.12.2026 14:05'];
        yield 'Date with timezone' => [new Date('2026-12-30T23:30:00Z', 'Y-m-d H:i'), '2026-12-31 00:30'];
        yield 'Date from timestamp' => [new Date('1798585200', 'Y-m-d'), '2026-12-30'];
        yield 'Date with change' => [new Date('2026-12-30', 'Y-m-d', '+1 week'), '2027-01-06'];
        yield 'Date from nothing' => [new Date(' ', 'Y-m-d'), ''];
        yield 'Hash' => [new Hash('a', 'md5'), '0cc175b9c0f1b6a831c399e269772661'];
        yield 'HtmlSpecialChars' => [new HtmlSpecialChars('<a> &amp;'), '&lt;a&gt; &amp;amp;'];
        yield 'HtmlSpecialChars with entities' => [new HtmlSpecialChars('<a> &amp;', true), '&lt;a&gt; &amp;'];
        yield 'IfEmpty with text' => [new IfEmpty('text', 'other'), 'text'];
        yield 'IfEmpty with spaces' => [new IfEmpty(" \n", 'other'), 'other'];
        yield 'IfEmpty with zero' => [new IfEmpty('0', 'other'), '0'];
        yield 'IfEmpty with value' => [new IfEmpty('', $field), 'field value'];
        yield 'Integer' => [new Integer('42 apples'), 42];
        yield 'Length' => [new Length('Ærlig'), '5'];
        yield 'Length of a list' => [new Length(['a' => 'b', 'c' => 'd']), '2'];
        yield 'Length of nothing' => [new Length(''), '0'];
        yield 'Length of a value' => [new Length($field), '11'];
        yield 'ListItem' => [new ListItem('a,b,c', 1), 'b'];
        yield 'ListItem from the end' => [new ListItem('a|b|c', -1, '|'), 'c'];
        yield 'ListItem that does not exist' => [new ListItem('a,b,c', 3), ''];
        yield 'ListItem before the beginning' => [new ListItem('a,b,c', -4), ''];
        yield 'Nl2Br' => [new Nl2Br("a\nb"), "a<br>\nb"];
        yield 'NumberFormat' => [new NumberFormat('1234.567'), '1,235'];
        yield 'NumberFormat with options' => [new NumberFormat('1234.567', 2, ',', ' '), '1 234,57'];
        yield 'Pad' => [new Pad('æ', 3, '-'), 'æ--'];
        yield 'Pad left' => [new Pad('7', 3, '0', PadSide::Left), '007'];
        yield 'Pad both' => [new Pad('7', 3, '-', PadSide::Both), '-7-'];
        yield 'Replace' => [new Replace('a.b.c', '.', '-'), 'a-b-c'];
        yield 'Replace with nothing' => [new Replace('a.b.c', '.'), 'abc'];
        yield 'Replace with value' => [new Replace('a b', 'b', $field), 'a field value'];
        yield 'Replace expression' => [new Replace("a  b\n c", '/\s+/', ' ', true), 'a b c'];
        yield 'Round' => [new Round('2.5'), 3];
        yield 'Round decimals' => [new Round('2.345', 1), 2.3];
        yield 'Round up' => [new Round('2.31', 1, RoundingMode::Up), 2.4];
        yield 'Round down' => [new Round('2.9', mode: RoundingMode::Down), 2];
        yield 'StripHtml' => [new StripHtml($html), 'Ærlig tekst'];
        yield 'Substring' => [new Substring('ærlig', 1, 3), 'rli'];
        yield 'Substring from the end' => [new Substring('ærlig', -2), 'ig'];
        yield 'Timestamp' => [new Timestamp('2026-12-30'), 1798585200];
        yield 'Timestamp with change' => [new Timestamp('1798585200', '+1 day'), 1798671600];
        yield 'Timestamp from nothing' => [new Timestamp(''), ''];
        yield 'Base64Decode' => [new Base64Decode('YSBi'), 'a b'];
        yield 'Base64Decode of an address' => [new Base64Decode('data:image/png;base64,YSBi'), 'a b'];
        yield 'Trim' => [new Trim(" a b\n"), 'a b'];
        yield 'UrlEncode' => [new UrlEncode('a b/c'), 'a%20b%2Fc'];
        yield 'Wrap' => [new Wrap('a', '« ', ' »'), '« a »'];
        yield 'Wrap with value' => [new Wrap('a', after: $field), 'afield value'];
        yield 'several' => [new Wrap(new ChangeCase(new Trim(' a '), LetterCase::Upper), '['), '[A'];
    }

    #[Test]
    #[DataProvider('transformDataProvider')]
    public function valueIsTransformed(ValueProvider $subject, string|int|float $expected): void
    {
        self::assertSame($expected, $subject->resolve($this->createFieldContext()));
    }

    #[Test]
    public function ifEmptyWorksWithLists(): void
    {
        $context = $this->createElementContext(['empty' => [], 'items' => ['a']]);

        self::assertSame(['a'], (new IfEmpty(new Input('empty'), new Input('items')))->resolve($context));
        self::assertSame(['a'], (new IfEmpty(new Input('items'), 'other'))->resolve($context));
    }

    #[Test]
    public function ifEmptyOnlyLoadsWhatItNeeds(): void
    {
        $then = $this->createMock(ValueProvider::class);
        $then->expects(self::never())->method('resolve');

        (new IfEmpty('text', $then))->resolve($this->createFieldContext());
    }

    public static function errorDataProvider(): array
    {
        return [
            'date' => [new Date('soon-ish', 'Y'), '"soon-ish" is not a date.'],
            'change of date' => [new Timestamp('2026-12-30', 'sometime'), '"2026-12-30 sometime" is not a date.'],
            'hash' => [new Hash('a', 'md6'), 'There is no hash algorithm "md6".'],
            'expression' => [new Replace('a', '/(/', '', true), 'The regular expression "/(/" is wrong'],
        ];
    }

    #[Test]
    #[DataProvider('errorDataProvider')]
    public function mistakeIsExplained(ValueProvider $subject, string $expectedMessage): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        $subject->resolve($this->createFieldContext());
    }

    #[Test]
    public function invalidBase64ThrowsException(): void
    {
        $this->expectExceptionCode(1767267909);

        (new Base64Decode('<html>'))->resolve($this->createFieldContext());
    }

    /**
     * Without a default for "value\", steps can fill in the previous result.
     */
    #[Test]
    public function allTransformsCanBeSteps(): void
    {
        $files = glob(dirname(__DIR__, 4) . '/Classes/Value/Transform/*.php');
        self::assertIsArray($files);
        self::assertGreaterThan(20, count($files));

        foreach ($files as $file) {
            $class = 'Mabolek\\Highlevel\\Value\\Transform\\' . basename($file, '.php');
            self::assertTrue(is_subclass_of($class, ValueProvider::class), $class);
            $reflection = new \ReflectionClass($class);

            if ($reflection->isAbstract()) {
                continue;
            }

            $parameter = array_column($reflection->getConstructor()?->getParameters() ?? [], null, 'name')['value'];

            self::assertFalse($parameter->isOptional(), $class);
            self::assertSame(
                $reflection->getShortName(),
                $reflection->getAttributes(YamlValue::class)[0]->newInstance()->name
            );
        }
    }
}
