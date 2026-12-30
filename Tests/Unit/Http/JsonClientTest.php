<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Mabolek\Highlevel\Http\ConnectionException;
use Mabolek\Highlevel\Http\HttpStatusException;
use Mabolek\Highlevel\Http\InvalidResponseException;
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

    #[Test]
    public function addressIsNeitherShownNorLoggedIfThereIsNoAnswer(): void
    {
        $url = 'https://user:password@api.example.com/events?key=secret';
        $this->logger = new TestLogger();
        $client = $this->createJsonClient(new ConnectException(
            'cURL error 7: Failed to connect for ' . $url,
            new Request('GET', $url),
            null,
            ['errno' => 7, 'error' => 'Failed to connect']
        ));

        try {
            $client->get($url);
            self::fail('There should be an exception.');
        } catch (ConnectionException $exception) {
            self::assertSame('The service could not be reached.', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }

        self::assertSame(
            [['No answer from {host}: {reason}', ['host' => 'api.example.com', 'reason' => 'Failed to connect']]],
            $this->logger->records
        );
    }

    #[Test]
    public function invalidAddressIsNotShown(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('The service could not be reached.');

        $this->createJsonClient(new Response())->get('https:///?key=secret');
    }

    public static function invalidResponseDataProvider(): array
    {
        return [
            'maintenance page' => ['GET', '<html>Maintenance</html>'],
            'incomplete JSON' => ['GET', '{"events": ['],
            'nothing' => ['GET', ''],
            'text after sending data' => ['POST', 'OK'],
        ];
    }

    #[Test]
    #[DataProvider('invalidResponseDataProvider')]
    public function responseThatIsNotJsonThrowsException(string $method, string $body): void
    {
        $this->expectException(InvalidResponseException::class);

        $this->createJsonClient(new Response(200, [], $body))->request($method, 'https://api.example.com/');
    }

    public static function emptyResponseDataProvider(): array
    {
        return [
            'no content' => ['GET', 204],
            'nothing to say after sending data' => ['POST', 201],
        ];
    }

    #[Test]
    #[DataProvider('emptyResponseDataProvider')]
    public function responseCanBeEmpty(string $method, int $status): void
    {
        $result = $this->createJsonClient(new Response($status))->request($method, 'https://api.example.com/');

        self::assertSame([], $result->get());
    }
}
