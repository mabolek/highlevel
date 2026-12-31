<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Mabolek\Highlevel\Http\HttpClient;
use Mabolek\Highlevel\Http\JsonClient;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Http\Client\GuzzleClientFactory;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Creates a JsonClient that never uses the network.
 */
trait JsonClientTestTrait
{
    /** @var list<array{request: RequestInterface, options: array}> */
    private array $transactions = [];

    private ?LoggerInterface $logger = null;

    private function createJsonClient(Response | \Throwable ...$responses): JsonClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->transactions));

        $clientFactory = self::createStub(GuzzleClientFactory::class);
        $clientFactory->method('getClient')->willReturn(new Client(['handler' => $stack]));

        return new JsonClient(new HttpClient(new RequestFactory($clientFactory), $this->logger ?? new NullLogger()));
    }

    private function getSentRequest(int $index = 0): RequestInterface
    {
        return $this->transactions[$index]['request'];
    }
}
