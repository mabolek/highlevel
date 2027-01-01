<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Data\NestedArray;

/**
 * Sends JSON, returns JSON, and turns every failure into an exception with a readable message.
 */
final readonly class JsonClient
{
    public function __construct(
        private HttpClient $httpClient,
    ) {
    }

    public function get(
        string $url,
        array $query = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
    ): NestedArray {
        return $this->request('GET', $url, query: $query, headers: $headers, errorPath: $errorPath, timeout: $timeout);
    }

    public function post(string $url, array $json, array $headers = [], string $errorPath = ''): NestedArray
    {
        return $this->request('POST', $url, json: $json, headers: $headers, errorPath: $errorPath);
    }

    /**
     * If there is no answer at all, it throws a ConnectionException.
     *
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @param string $body Sent as it is, instead of $json
     * @throws InvalidResponseException
     */
    public function request(
        string $method,
        string $url,
        array $query = [],
        array $json = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
        string $body = '',
    ): NestedArray {
        $response = $this->httpClient->request(
            $method,
            $url,
            $query,
            $json,
            $headers,
            $errorPath,
            $timeout,
            $body
        );
        $content = (string)$response->getBody();

        // Services that receive data often have nothing to say.
        if ($content === '' && ($response->getStatusCode() === 204 || strtoupper($method) !== 'GET')) {
            return new NestedArray([]);
        }

        try {
            return new NestedArray((array)json_decode($content, true, flags: JSON_THROW_ON_ERROR));
        } catch (\JsonException) {
            throw new InvalidResponseException('The answer of the service is not JSON.', 1767267882);
        }
    }
}
