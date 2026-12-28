<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Http;

use GuzzleHttp\Psr7\Response;
use Mabolek\Highlevel\Http\HttpStatusException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class JsonClientTest extends UnitTestCase
{
    use JsonClientTestTrait;

    #[Test]
    public function getSendsQueryButNoBody(): void
    {
        $result = $this->createJsonClient(new Response(200, [], '{"a":1}'))
            ->get('https://api.example.com/events', ['city' => 'Accra & Tema'], ['X-API-Key' => 'secret']);

        self::assertSame(['a' => 1], $result->get());
        self::assertSame('GET', $this->getSentRequest()->getMethod());
        self::assertSame('city=Accra%20%26%20Tema', $this->getSentRequest()->getUri()->getQuery());
        self::assertSame('secret', $this->getSentRequest()->getHeaderLine('X-API-Key'));
        self::assertSame('', (string)$this->getSentRequest()->getBody());
    }

    #[Test]
    public function queryInUrlIsKept(): void
    {
        $this->createJsonClient(new Response(200, [], '{}'))->get('https://api.example.com/events?city=Oslo');

        self::assertSame('city=Oslo', $this->getSentRequest()->getUri()->getQuery());
    }

    #[Test]
    public function postSendsJson(): void
    {
        $this->createJsonClient(new Response(201, [], '{}'))
            ->post('https://api.example.com/events', ['name' => 'Concert']);

        self::assertSame('POST', $this->getSentRequest()->getMethod());
        self::assertSame('{"name":"Concert"}', (string)$this->getSentRequest()->getBody());
    }

    #[Test]
    public function requestHasTimeout(): void
    {
        $this->createJsonClient(new Response(200, [], '{}'))->get('https://api.example.com/', timeout: 5);

        self::assertSame(5, $this->transactions[0]['options']['timeout']);
    }

    public static function errorDataProvider(): array
    {
        return [
            'message at error path' => [
                '{"error":{"message":"No credits"}}',
                'error.message',
                'status 422: No credits',
            ],
            'nothing at error path' => ['{}', 'error.message', 'status 422.'],
            'no error path' => ['{"error":"No credits"}', '', 'status 422.'],
            'response is not JSON' => ['<html>', 'error', 'status 422.'],
        ];
    }

    #[Test]
    #[DataProvider('errorDataProvider')]
    public function errorStatusThrowsException(string $body, string $errorPath, string $expectedMessage): void
    {
        $this->expectException(HttpStatusException::class);
        $this->expectExceptionCode(422);
        $this->expectExceptionMessage($expectedMessage);

        $this->createJsonClient(new Response(422, [], $body))->get('https://api.example.com/', errorPath: $errorPath);
    }
}
