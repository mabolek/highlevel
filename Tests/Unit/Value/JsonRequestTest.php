<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use GuzzleHttp\Psr7\Response;
use Mabolek\Highlevel\Tests\Unit\Http\HttpClientTestTrait;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Request\JsonRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class JsonRequestTest extends UnitTestCase
{
    use ContextTestTrait;
    use HttpClientTestTrait;

    #[Test]
    public function valuesAreResolvedInAllPartsOfTheRequest(): void
    {
        $city = new Input('city');
        $request = new JsonRequest(
            $this->createJsonClient(new Response(200, [], '{"data":{"events":[1,2]}}')),
            'https://api.example.com/{city}/events',
            'data.events',
            'POST',
            ['city' => $city],
            ['q' => $city],
            ['filter' => ['city' => $city]],
            ['X-City' => $city],
        );

        self::assertSame([1, 2], $request->resolve($this->createElementContext(['city' => 'Oslo'])));
        self::assertSame('https://api.example.com/Oslo/events?q=Oslo', (string)$this->getSentRequest()->getUri());
        self::assertSame('{"filter":{"city":"Oslo"}}', (string)$this->getSentRequest()->getBody());
        self::assertSame('Oslo', $this->getSentRequest()->getHeaderLine('X-City'));
    }

    #[Test]
    public function requestUsesGetByDefault(): void
    {
        $client = $this->createJsonClient(new Response(200, [], '{}'));

        (new JsonRequest($client, 'https://api.example.com/'))->resolve($this->createElementContext());

        self::assertSame('GET', $this->getSentRequest()->getMethod());
    }

    #[Test]
    public function requestCanUseResultOfAnotherRequest(): void
    {
        $client = $this->createJsonClient(new Response(200, [], '{"token":"abc"}'), new Response(200, [], '{}'));
        $token = new JsonRequest($client, 'https://api.example.com/token', 'token');

        (new JsonRequest($client, 'https://api.example.com/', headers: ['X-Token' => $token]))
            ->resolve($this->createElementContext());

        self::assertSame('abc', $this->getSentRequest(1)->getHeaderLine('X-Token'));
    }

    public static function urlVariableDataProvider(): array
    {
        return [
            'slash' => ['../admin', '/events/..%2Fadmin'],
            'question mark' => ['1?admin=1', '/events/1%3Fadmin%3D1'],
            'hash' => ['1#a', '/events/1%23a'],
            'umlaut' => ['ä', '/events/%C3%A4'],
        ];
    }

    #[Test]
    #[DataProvider('urlVariableDataProvider')]
    public function urlVariablesCannotChangeTheAddress(string $itemId, string $expectedPath): void
    {
        $this->resolveWithItemId($itemId);

        self::assertSame($expectedPath, $this->getSentRequest()->getUri()->getPath());
        self::assertSame('', $this->getSentRequest()->getUri()->getQuery());
    }

    public static function forbiddenUrlVariableDataProvider(): array
    {
        return ['empty' => [''], 'current folder' => ['.'], 'parent folder' => ['..']];
    }

    #[Test]
    #[DataProvider('forbiddenUrlVariableDataProvider')]
    public function urlVariablesThatLeadElsewhereThrowException(string $itemId): void
    {
        $this->expectExceptionCode(1767267831);

        $this->resolveWithItemId($itemId);
    }

    private function resolveWithItemId(string $itemId): void
    {
        (new JsonRequest(
            $this->createJsonClient(new Response(200, [], '{}')),
            'https://api.example.com/events/{id}',
            urlVariables: ['id' => new ItemId()]
        ))->resolve($this->createElementContext(itemId: $itemId));
    }
}
