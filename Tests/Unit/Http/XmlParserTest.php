<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Http;

use Mabolek\Highlevel\Http\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class XmlParserTest extends UnitTestCase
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
        self::assertSame($expected, XmlParser::parse($xml));
    }

    #[Test]
    public function listsAreAlwaysLists(): void
    {
        $xml = '<a><item><tag>1</tag></item></a>';

        self::assertSame(['a' => ['item' => ['tag' => '1']]], XmlParser::parse($xml));
        self::assertSame(['a' => ['item' => [['tag' => ['1']]]]], XmlParser::parse($xml, ['item', 'tag']));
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

        XmlParser::parse($xml);
    }
}
