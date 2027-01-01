<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Data;

use Mabolek\Highlevel\Data\Xml;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class XmlTest extends UnitTestCase
{
    public static function xmlDataProvider(): array
    {
        return [
            'text' => ['<a> b </a>', ['a' => 'b']],
            'CDATA' => ['<a><![CDATA[<b>1</b>]]> &amp; c</a>', ['a' => '<b>1</b> & c']],
            'nothing' => ['<a/>', ['a' => '']],
            'comment' => ['<a><!-- b -->c</a>', ['a' => 'c']],
            'elements' => ["<a>\n <b>1</b>\n <c>2</c>\n</a>", ['a' => ['b' => '1', 'c' => '2']]],
            'several elements' => ['<a><b>1</b><c>2</c><b>3</b></a>', ['a' => ['b' => ['1', '3'], 'c' => '2']]],
            'attributes' => ['<a b="1"/>', ['a' => ['_b' => '1']]],
            'attributes and text' => ['<a b="1">2</a>', ['a' => ['_b' => '1', '_text' => '2']]],
            'prefix' => [
                '<a xmlns:dc="https://example.com"><dc:b dc:c="1">2</dc:b></a>',
                ['a' => ['dc_b' => ['_dc_c' => '1', '_text' => '2']]],
            ],
            'other encoding' => ["<?xml version=\"1.0\" encoding=\"ISO-8859-1\"?><a>\xe6</a>", ['a' => 'æ']],
            'document type' => ['<!DOCTYPE a PUBLIC "b" "https://example.com/a.dtd"><a>b</a>', ['a' => 'b']],
        ];
    }

    #[Test]
    #[DataProvider('xmlDataProvider')]
    public function xmlBecomesArray(string $xml, array $expected): void
    {
        self::assertSame($expected, Xml::decode($xml));
    }

    #[Test]
    public function listsAreAlwaysLists(): void
    {
        $xml = '<a><item><tag>1</tag></item></a>';

        self::assertSame(['a' => ['item' => ['tag' => '1']]], Xml::decode($xml));
        self::assertSame(['a' => ['item' => [['tag' => ['1']]]]], Xml::decode($xml, ['item', 'tag']));
    }

    public static function invalidDataProvider(): array
    {
        return [
            'nothing' => ['', 1767267930],
            'JSON' => ['{"a": 1}', 1767267930],
            'HTML' => ['<p>a<br></p>', 1767267930],
            'entities' => ['<!DOCTYPE a [<!ENTITY b "c">]><a>&b;</a>', 1767267931],
            'file' => ['<!DOCTYPE a [<!ENTITY b SYSTEM "file:///etc/passwd">]><a>&b;</a>', 1767267931],
        ];
    }

    #[Test]
    #[DataProvider('invalidDataProvider')]
    public function otherContentThrowsException(string $xml, int $code): void
    {
        $this->expectExceptionCode($code);

        Xml::decode($xml);
    }

    public static function arrayDataProvider(): array
    {
        return [
            'text' => [['a' => 'b & <c>'], '<a>b &amp; &lt;c&gt;</a>'],
            'nothing' => [['a' => null], '<a></a>'],
            'no content' => [['a' => []], '<a/>'],
            'booleans and numbers' => [['a' => ['b' => true, 'c' => 1.5]], '<a><b>true</b><c>1.5</c></a>'],
            'attributes' => [['a' => ['_b' => '"1"', '_text' => 'c']], '<a b="&quot;1&quot;">c</a>'],
            'list' => [['a' => ['b' => ['1', ['c' => '2']]]], '<a><b>1</b><b><c>2</c></b></a>'],
            'empty list' => [['a' => ['b' => [], 'c' => '1']], '<a><c>1</c></a>'],
            'prefix' => [
                ['rss' => ['_xmlns:dc' => 'https://example.com', 'dc:creator' => 'Kari']],
                '<rss xmlns:dc="https://example.com"><dc:creator>Kari</dc:creator></rss>',
            ],
        ];
    }

    #[Test]
    #[DataProvider('arrayDataProvider')]
    public function arrayBecomesXml(array $data, string $expected): void
    {
        self::assertSame('<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $expected . "\n", Xml::encode($data));
    }

    #[Test]
    public function arraySurvivesRoundTrip(): void
    {
        $data = ['a' => ['_b' => 'æ', 'c' => ['1', ['_d' => '2', '_text' => '3']]]];

        self::assertSame($data, Xml::decode(Xml::encode($data)));
    }

    public static function invalidArrayDataProvider(): array
    {
        return [
            'nothing' => [[], 1767267936],
            'two elements' => [['a' => 1, 'b' => 2], 1767267936],
            'list' => [['a'], 1767267936],
            'list of outermost elements' => [['a' => ['b', 'c']], 1767267936],
            'name of element' => [['a b' => 1], 1767267937],
            'name of attribute' => [['a' => ['_b c' => 1]], 1767267937],
            'list in attribute' => [['a' => ['_b' => [1]]], 1767267938],
            'control character' => [['a' => "\x01"], 1767267939],
            'encoding' => [['a' => "\xff"], 1767267939],
        ];
    }

    #[Test]
    #[DataProvider('invalidArrayDataProvider')]
    public function otherArrayThrowsException(array $data, int $code): void
    {
        $this->expectExceptionCode($code);

        Xml::encode($data);
    }
}
