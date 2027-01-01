<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value\Transform;

use Mabolek\Highlevel\DependencyInjection\TransformerSignature;
use Mabolek\Highlevel\Tests\Unit\Value\ContextTestTrait;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Transform\Base64Decode;
use Mabolek\Highlevel\Value\Transform\Base64Encode;
use Mabolek\Highlevel\Value\Transform\Bytes;
use Mabolek\Highlevel\Value\Transform\ChangeCase;
use Mabolek\Highlevel\Value\Transform\Crop;
use Mabolek\Highlevel\Value\Transform\CropHtml;
use Mabolek\Highlevel\Value\Transform\DataUri;
use Mabolek\Highlevel\Value\Transform\Date;
use Mabolek\Highlevel\Value\Transform\Extract;
use Mabolek\Highlevel\Value\Transform\Hash;
use Mabolek\Highlevel\Value\Transform\HtmlSpecialChars;
use Mabolek\Highlevel\Value\Transform\IfEmpty;
use Mabolek\Highlevel\Value\Transform\Integer;
use Mabolek\Highlevel\Value\Transform\JsonDecode;
use Mabolek\Highlevel\Value\Transform\JsonEncode;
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
use Mabolek\Highlevel\Value\Transform\Slice;
use Mabolek\Highlevel\Value\Transform\StripHtml;
use Mabolek\Highlevel\Value\Transform\Substring;
use Mabolek\Highlevel\Value\Transform\TextTemplate;
use Mabolek\Highlevel\Value\Transform\Timestamp;
use Mabolek\Highlevel\Value\Transform\Trim;
use Mabolek\Highlevel\Value\Transform\UrlEncode;
use Mabolek\Highlevel\Value\Transform\Wrap;
use Mabolek\Highlevel\Value\Transform\XmlDecode;
use Mabolek\Highlevel\Value\TransformedValue;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueTransformer;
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
        $eight = new TransformedValue(new Integer(), '8', ['string']);
        $html = 'Ærlig <a href="/Path">tekst</a>';

        yield 'Base64Encode' => [new Base64Encode(), 'æ', 'w6Y='];
        yield 'Bytes' => [new Bytes(), '1572864', '1.50 Mi'];
        yield 'Bytes with own labels' => [new Bytes(' B| kB', 1000, 0), '2000', '2 kB'];
        yield 'upper' => [new ChangeCase(LetterCase::Upper), $html, 'ÆRLIG <a href="/Path">TEKST</a>'];
        yield 'lower' => [new ChangeCase(LetterCase::Lower), 'ÆRLIG', 'ærlig'];
        yield 'capitalize' => [new ChangeCase(LetterCase::Capitalize), 'ærlig tekst', 'Ærlig Tekst'];
        yield 'upperFirst' => [new ChangeCase(LetterCase::UpperFirst), 'ærlig tekst', 'Ærlig tekst'];
        yield 'lowerFirst' => [new ChangeCase(LetterCase::LowerFirst), 'ÆRLIG', 'æRLIG'];
        yield 'upperCamelCase' => [new ChangeCase(LetterCase::UpperCamelCase), 'my_extension', 'MyExtension'];
        yield 'lowerCamelCase' => [new ChangeCase(LetterCase::LowerCamelCase), 'my_extension', 'myExtension'];
        yield 'less than is not a tag' => [new ChangeCase(LetterCase::Upper), '5 < 6 apples', '5 < 6 APPLES'];
        yield 'Crop' => [new Crop($textCropper, 11), 'Å lese en bok', 'Å lese en…'];
        yield 'Crop at word' => [new Crop($textCropper, 8), 'Å lese en bok', 'Å lese…'];
        yield 'Crop in word' => [new Crop($textCropper, 8, '', false), 'Å lese en bok', 'Å lese e'];
        yield 'Crop is not needed' => [new Crop($textCropper, 6), 'Å lese', 'Å lese'];
        yield 'Crop with value' => [new Crop($textCropper, $eight), 'Å lese en bok', 'Å lese…'];
        yield 'CropHtml' => [new CropHtml($htmlCropper, 6), '<p>Å <b>lese en</b> bok</p>', '<p>Å <b>lese…</b></p>'];
        yield 'Date' => [new Date('d.m.Y H:i'), '2026-12-30 14:05', '30.12.2026 14:05'];
        yield 'Date with timezone' => [new Date('Y-m-d H:i'), '2026-12-30T23:30:00Z', '2026-12-31 00:30'];
        yield 'Date from timestamp' => [new Date('Y-m-d'), '1798585200', '2026-12-30'];
        yield 'Date with change' => [new Date('Y-m-d', '+1 week'), '2026-12-30', '2027-01-06'];
        yield 'Date from nothing' => [new Date('Y-m-d'), ' ', ''];
        yield 'Hash' => [new Hash('md5'), 'a', '0cc175b9c0f1b6a831c399e269772661'];
        yield 'HtmlSpecialChars' => [new HtmlSpecialChars(), '<a> &amp;', '&lt;a&gt; &amp;amp;'];
        yield 'HtmlSpecialChars with entities' => [new HtmlSpecialChars(true), '<a> &amp;', '&lt;a&gt; &amp;'];
        yield 'IfEmpty with text' => [new IfEmpty('other'), 'text', 'text'];
        yield 'IfEmpty with spaces' => [new IfEmpty('other'), " \n", 'other'];
        yield 'IfEmpty with zero' => [new IfEmpty('other'), '0', '0'];
        yield 'IfEmpty with value' => [new IfEmpty($field), '', 'field value'];
        yield 'Integer' => [new Integer(), '42 apples', 42];
        yield 'Length' => [new Length(), 'Ærlig', 5];
        yield 'Length of a list' => [new Length(), ['a' => 'b', 'c' => 'd'], 2];
        yield 'Length of nothing' => [new Length(), '', 0];
        yield 'ListItem' => [new ListItem(1), 'a,b,c', 'b'];
        yield 'ListItem from the end' => [new ListItem(-1, '|'), 'a|b|c', 'c'];
        yield 'ListItem that does not exist' => [new ListItem(3), 'a,b,c', ''];
        yield 'ListItem before the beginning' => [new ListItem(-4), 'a,b,c', ''];
        yield 'Nl2Br' => [new Nl2Br(), "a\nb", "a<br>\nb"];
        yield 'NumberFormat' => [new NumberFormat(), '1234.567', '1,235'];
        yield 'NumberFormat with options' => [new NumberFormat(2, ',', ' '), '1234.567', '1 234,57'];
        yield 'Pad' => [new Pad(3, '-'), 'æ', 'æ--'];
        yield 'Pad left' => [new Pad(3, '0', PadSide::Left), '7', '007'];
        yield 'Pad both' => [new Pad(3, '-', PadSide::Both), '7', '-7-'];
        yield 'Replace' => [new Replace('.', '-'), 'a.b.c', 'a-b-c'];
        yield 'Replace with nothing' => [new Replace('.'), 'a.b.c', 'abc'];
        yield 'Replace with value' => [new Replace('b', $field), 'a b', 'a field value'];
        yield 'Replace expression' => [new Replace('/\s+/', ' ', true), "a  b\n c", 'a b c'];
        yield 'Round' => [new Round(), '2.5', 3];
        yield 'Round decimals' => [new Round(1), '2.345', 2.3];
        yield 'Round up' => [new Round(1, RoundingMode::Up), '2.31', 2.4];
        yield 'Round down' => [new Round(mode: RoundingMode::Down), '2.9', 2];
        yield 'StripHtml' => [new StripHtml(), $html, 'Ærlig tekst'];
        yield 'Substring' => [new Substring(1, 3), 'ærlig', 'rli'];
        yield 'Substring from the end' => [new Substring(-2), 'ærlig', 'ig'];
        yield 'Timestamp' => [new Timestamp(), '2026-12-30', 1798585200];
        yield 'Timestamp with change' => [new Timestamp('+1 day'), '1798585200', 1798671600];
        yield 'Timestamp from nothing' => [new Timestamp(), '', ''];
        yield 'Base64Decode' => [new Base64Decode(), 'YSBi', 'a b'];
        yield 'Base64Decode of an address' => [new Base64Decode(), 'data:image/png;base64,YSBi', 'a b'];
        yield 'Trim' => [new Trim(), " a b\n", 'a b'];
        yield 'UrlEncode' => [new UrlEncode(), 'a b/c', 'a%20b%2Fc'];
        yield 'Wrap' => [new Wrap('« ', ' »'), 'a', '« a »'];
        yield 'DataUri' => [new DataUri(), 'a text', 'data:text/plain;base64,YSB0ZXh0'];
        yield 'Extract' => [new Extract('a.1.b'), ['a' => [1, ['b' => ['c']]]], ['c']];
        yield 'JsonDecode' => [new JsonDecode(), '{"a":{"b":[1.0]}}', ['a' => ['b' => [1.0]]]];
        yield 'JsonDecode of a text' => [new JsonDecode(), '"a"', 'a'];
        yield 'JsonEncode' => [new JsonEncode(), ['a' => ['æ/', 1.0, true]], '{"a":["æ/",1.0,true]}'];
        yield 'Slice' => [new Slice(0, 2), ['a', 'b', 'c'], ['a', 'b']];
        yield 'Slice from the end' => [new Slice(-2), ['a', 'b', 'c'], ['b', 'c']];
        yield 'Slice of a short list' => [new Slice(1, 5), ['a', 'b'], ['b']];
        yield 'TextTemplate' => [
            new TextTemplate('{a.b} & {c_d} { a } {"x": 1}'),
            ['a' => ['b' => '<1>'], 'c_d' => 2],
            '<1> & 2 { a } {"x": 1}',
        ];
        yield 'TextTemplate fills in once' => [new TextTemplate('{a}{b}'), ['a' => '{b}', 'b' => null], '{b}'];
        yield 'TextTemplate with a text' => [new TextTemplate('« {value} »'), 'a', '« a »'];
        yield 'TextTemplate with a list' => [new TextTemplate('{value.1}'), ['a', 'b'], 'b'];
        yield 'TextTemplate from a value' => [new TextTemplate($field), 'a', 'field value'];
        yield 'XmlDecode' => [new XmlDecode(['b']), '<a><b>1</b></a>', ['a' => ['b' => ['1']]]];
        yield 'Wrap with value' => [new Wrap(after: $field), 'a', 'afield value'];
    }

    #[Test]
    #[DataProvider('transformDataProvider')]
    public function valueIsTransformed(ValueTransformer $subject, mixed $value, mixed $expected): void
    {
        self::assertSame($expected, $subject($value, $this->createFieldContext()));
    }

    #[Test]
    public function ifEmptyWorksWithLists(): void
    {
        $context = $this->createElementContext(['items' => ['a']]);

        self::assertSame(['a'], (new IfEmpty(new Input('items')))([], $context));
        self::assertSame(['a'], (new IfEmpty('other'))(['a'], $context));
    }

    #[Test]
    public function ifEmptyOnlyLoadsWhatItNeeds(): void
    {
        $then = $this->createMock(ValueProvider::class);
        $then->expects(self::never())->method('resolve');

        (new IfEmpty($then))('text', $this->createFieldContext());
    }

    public static function errorDataProvider(): array
    {
        return [
            'date' => [new Date('Y'), 'soon-ish', '"soon-ish" is not a date.'],
            'change of date' => [new Timestamp('sometime'), '2026-12-30', '"2026-12-30 sometime" is not a date.'],
            'hash' => [new Hash('md6'), 'a', 'There is no hash algorithm "md6".'],
            'expression' => [new Replace('/(/', '', true), 'a', 'The regular expression "/(/" is wrong'],
            'Base64' => [new Base64Decode(), '<html>', 'The text is not encoded with Base64.'],
            'JSON' => [new JsonDecode(), '<html>', 'This is not JSON.'],
            'XML' => [new XmlDecode(), '{}', 'This is not XML.'],
            'content for JSON' => [new JsonEncode(), "\xff", 'This cannot be written as JSON: Malformed UTF-8'],
            'path' => [new Extract('a.b'), ['a' => []], 'There is nothing at "a.b".'],
            'template' => [new TextTemplate('{a}'), ['b' => 1], 'There is no text at "a".'],
            'template with a list' => [new TextTemplate('{a}'), ['a' => [1]], 'There is no text at "a".'],
        ];
    }

    #[Test]
    #[DataProvider('errorDataProvider')]
    public function mistakeIsExplained(ValueTransformer $subject, mixed $value, string $expectedMessage): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        $subject($value, $this->createFieldContext());
    }

    #[Test]
    public function contextIsOnlyNeededForOtherValues(): void
    {
        self::assertSame('ABC', (new ChangeCase(LetterCase::Upper))('abc'));
    }

    #[Test]
    public function allTransformsCanBeUsedInYaml(): void
    {
        $files = glob(dirname(__DIR__, 4) . '/Classes/Value/Transform/*.php');
        self::assertIsArray($files);
        self::assertGreaterThan(30, count($files));

        foreach ($files as $file) {
            $class = 'Mabolek\\Highlevel\\Value\\Transform\\' . basename($file, '.php');
            self::assertTrue(is_subclass_of($class, ValueTransformer::class), $class);
            TransformerSignature::fromClass($class);
            $reflection = new \ReflectionClass($class);

            self::assertSame(
                $reflection->getShortName(),
                $reflection->getAttributes(YamlValue::class)[0]->newInstance()->name
            );
        }
    }
}
