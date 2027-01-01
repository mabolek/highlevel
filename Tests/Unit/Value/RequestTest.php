<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use GuzzleHttp\Psr7\Response;
use Mabolek\Highlevel\Tests\Unit\Http\HttpClientTestTrait;
use Mabolek\Highlevel\Value\Source\HttpRequest;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\JsonRequest;
use Mabolek\Highlevel\Value\Source\XmlRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * What HttpRequest and XmlRequest do in addition to JsonRequest
 */
final class RequestTest extends UnitTestCase
{
    use ContextTestTrait;
    use HttpClientTestTrait;

    private const URL = 'https://api.example.com/';

    #[Test]
    public function httpRequestReturnsAnswerAsItIs(): void
    {
        $request = new HttpRequest(
            $this->createHttpClient(new Response(200, [], "\x89PNG")),
            self::URL,
            'POST',
            json: ['city' => new Input('city')]
        );

        self::assertSame("\x89PNG", $request->resolve($this->createElementContext(['city' => 'Oslo'])));
        self::assertSame('{"city":"Oslo"}', (string)$this->getSentRequest()->getBody());
    }

    public static function feedDataProvider(): array
    {
        return [
            'several' => ['<item><title>A</title></item><item/>', 'rss.channel.item', [['title' => 'A'], '']],
            'one' => ['<item><title>A</title></item>', 'rss.channel.item', [['title' => 'A']]],
            'none' => ['<title>B</title>', 'rss.channel.item', []],
            'nothing at all' => ['', 'rss.channel.item', []],
            'text' => ['<title>B</title>', 'rss.channel.title', 'B'],
            'everything' => ['<title>B</title>', '', ['rss' => ['channel' => ['title' => 'B']]]],
        ];
    }

    #[Test]
    #[DataProvider('feedDataProvider')]
    public function xmlRequestReturnsPartOfAnswer(string $content, string $path, string|array $expected): void
    {
        $client = $this->createXmlClient(new Response(200, [], '<rss><channel>' . $content . '</channel></rss>'));
        $request = new XmlRequest($client, self::URL, $path, lists: ['item']);

        self::assertSame($expected, $request->resolve($this->createElementContext()));
    }

    #[Test]
    public function missingListInUnexpectedAnswerThrowsException(): void
    {
        $this->expectExceptionCode(1767267810);

        (new XmlRequest(
            $this->createXmlClient(new Response(200, [], '<html/>')),
            self::URL,
            'rss.channel.item',
            lists: ['item']
        ))->resolve($this->createElementContext());
    }

    #[Test]
    public function bodyIsSentAsItIs(): void
    {
        $context = $this->createElementContext(['text' => '<a/>']);
        $arguments = ['method' => 'POST', 'body' => new Input('text')];
        $xml = new Response(200, [], '<b/>');

        (new XmlRequest($this->createXmlClient($xml), self::URL, ...$arguments))->resolve($context);
        (new XmlRequest(
            $this->createXmlClient($xml),
            self::URL,
            headers: ['content-type' => 'text/xml'],
            method: 'POST',
            body: '<c/>'
        ))->resolve($context);
        (new JsonRequest($this->createJsonClient(new Response(204)), self::URL, ...$arguments))->resolve($context);

        self::assertSame('<a/>', (string)$this->getSentRequest()->getBody());
        self::assertSame('application/xml', $this->getSentRequest()->getHeaderLine('Content-Type'));
        self::assertSame('text/xml', $this->getSentRequest(1)->getHeaderLine('Content-Type'));
        self::assertSame('<a/>', (string)$this->getSentRequest(2)->getBody());
        self::assertSame('', $this->getSentRequest(2)->getHeaderLine('Content-Type'));
    }

    #[Test]
    public function answerToSentXmlCanBeEmpty(): void
    {
        $request = new XmlRequest($this->createXmlClient(new Response(204)), self::URL, method: 'POST', body: '<a/>');

        self::assertSame([], $request->resolve($this->createElementContext()));
    }

    public static function errorDataProvider(): array
    {
        return [
            'JSON' => ['{"error":{"message":"No"}}', 'The service answered with status 500: No'],
            'XML' => ['<error><message>No</message></error>', 'The service answered with status 500: No'],
            'something else' => ['Oops', 'The service answered with status 500.'],
        ];
    }

    #[Test]
    #[DataProvider('errorDataProvider')]
    public function errorCanHaveAnyFormat(string $body, string $expectedMessage): void
    {
        $this->expectExceptionMessage($expectedMessage);

        (new HttpRequest(
            $this->createHttpClient(new Response(500, [], $body)),
            self::URL,
            errorPath: 'error.message'
        ))->resolve($this->createElementContext());
    }

    #[Test]
    public function onlyWebAddressesCanBeUsed(): void
    {
        $this->expectExceptionCode(1767267912);

        (new HttpRequest($this->createHttpClient(), 'file:///etc/passwd'))->resolve($this->createElementContext());
    }
}
