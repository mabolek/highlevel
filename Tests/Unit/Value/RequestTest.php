<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use GuzzleHttp\Psr7\Response;
use Mabolek\Highlevel\Tests\Unit\Http\HttpClientTestTrait;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\Request\HttpRequest;
use Mabolek\Highlevel\Value\Source\Request\JsonRequest;
use Mabolek\Highlevel\Value\Source\Request\XmlRequest;
use Mabolek\Highlevel\Value\ValueProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\File;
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
        $request = new HttpRequest($this->createHttpClient(new Response(200, [], "\x89PNG")), self::URL);

        self::assertSame("\x89PNG", $request->resolve($this->createElementContext()));
        self::assertSame('', (string)$this->getSentRequest()->getBody());
    }

    /**
     * @return array<string, array{class-string, mixed, string, string}>
     */
    public static function sentDataProvider(): array
    {
        $city = new Input('city');

        return [
            'text' => [HttpRequest::class, $city, 'Bodø', ''],
            'form' => [HttpRequest::class, ['a' => $city], 'a=Bod%C3%B8', 'application/x-www-form-urlencoded'],
            'JSON' => [JsonRequest::class, ['a' => [$city]], '{"a":["Bodø"]}', 'application/json'],
            'XML' => [
                XmlRequest::class,
                ['a' => ['b' => $city]],
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<a><b>Bodø</b></a>\n",
                'application/xml',
            ],
        ];
    }

    #[Test]
    #[DataProvider('sentDataProvider')]
    public function dataIsSentInFormatOfRequest(string $class, mixed $data, string $body, string $contentType): void
    {
        $response = new Response(200, [], $class === XmlRequest::class ? '<b/>' : '{}');
        $client = match ($class) {
            HttpRequest::class => $this->createHttpClient($response),
            JsonRequest::class => $this->createJsonClient($response),
            default => $this->createXmlClient($response),
        };

        (new $class($client, self::URL, method: 'POST', data: $data))
            ->resolve($this->createElementContext(['city' => 'Bodø']));

        self::assertSame($body, (string)$this->getSentRequest()->getBody());
        self::assertSame($contentType, $this->getSentRequest()->getHeaderLine('Content-Type'));
    }

    #[Test]
    public function contentTypeCanBeChanged(): void
    {
        (new XmlRequest(
            $this->createXmlClient(new Response(200, [], '<b/>')),
            self::URL,
            method: 'POST',
            data: ['a' => 1],
            headers: ['content-type' => 'text/xml']
        ))->resolve($this->createElementContext());

        self::assertSame('text/xml', $this->getSentRequest()->getHeaderLine('Content-Type'));
    }

    #[Test]
    public function contentOfFileIsSent(): void
    {
        $file = self::createStub(File::class);
        $file->method('getContents')->willReturn('content');
        $value = self::createStub(ValueProvider::class);
        $value->method('resolve')->willReturn($file);

        (new HttpRequest($this->createHttpClient(new Response()), self::URL, 'POST', data: $value))
            ->resolve($this->createElementContext());

        self::assertSame('content', (string)$this->getSentRequest()->getBody());
    }

    #[Test]
    public function textCannotBeSentAsXml(): void
    {
        $this->expectExceptionMessage('Expected a list or an object, but got text.');

        (new XmlRequest($this->createXmlClient(), self::URL, method: 'POST', data: new Input('city')))
            ->resolve($this->createElementContext(['city' => 'a']));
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
    public function answerToSentXmlCanBeEmpty(): void
    {
        $client = $this->createXmlClient(new Response(204));
        $request = new XmlRequest($client, self::URL, method: 'POST', data: ['a' => 1]);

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
