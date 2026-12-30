<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Takes the place of all external services. Nothing in the tests uses the network.
 */
final class Service
{
    /** @var list<string> Method, address, and body of all requests */
    public static array $requests = [];

    /** @var list<string> */
    public static array $apiKeys = [];

    public static bool $isDown = false;

    /** @var array<string, array{int, mixed}> Status and data by path */
    private static array $responses = [];

    public static function reset(): void
    {
        self::$requests = [];
        self::$apiKeys = [];
        self::$responses = [];
        self::$isDown = false;
    }

    /**
     * @param mixed $data Sent as JSON, except for text, which is sent as it is. A closure gets the query and the body.
     */
    public static function answer(string $path, mixed $data, int $status = 200): void
    {
        self::$responses[$path] = [$status, $data];
    }

    /**
     * Guzzle middleware, see HTTP/handler in the configuration of the test instance
     */
    public static function middleware(): \Closure
    {
        return static function (RequestInterface $request): PromiseInterface {
            $uri = $request->getUri();
            self::$requests[] = trim($request->getMethod() . ' ' . $uri->getPath() . '?' . $uri->getQuery(), '?');
            self::$apiKeys[] = $request->getHeaderLine('X-API-Key');

            if (self::$isDown) {
                throw new ConnectException(
                    'Failed to connect for ' . $uri,
                    $request,
                    null,
                    ['error' => 'Failed to connect']
                );
            }

            [$status, $data] = self::$responses[$uri->getPath()] ?? [404, ['error' => 'Unknown path']];

            if ($data instanceof \Closure) {
                parse_str($uri->getQuery(), $query);
                $data = $data($query, (string)$request->getBody());
            }

            $body = is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR);

            return Create::promiseFor(new Response($status, [], $body));
        };
    }
}
