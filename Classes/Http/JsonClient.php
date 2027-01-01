<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Data\InvalidDataException;
use Mabolek\Highlevel\Data\Json;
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

    public function post(string $url, mixed $data, array $headers = [], string $errorPath = ''): NestedArray
    {
        return $this->request('POST', $url, data: $data, headers: $headers, errorPath: $errorPath);
    }

    /**
     * If there is no answer at all, it throws a ConnectionException.
     *
     * @param mixed $data Is sent as JSON, unless it is empty
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @throws InvalidResponseException
     */
    public function request(
        string $method,
        string $url,
        array $query = [],
        mixed $data = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
    ): NestedArray {
        $body = '';

        if (!in_array($data, [[], '', null], true)) {
            $body = Json::encode($data);
            $headers = HttpClient::addContentType($headers, 'application/json');
        }

        $response = $this->httpClient->request($method, $url, $query, $body, $headers, $errorPath, $timeout);
        $content = (string)$response->getBody();

        // Services that receive data often have nothing to say.
        if ($content === '' && ($response->getStatusCode() === 204 || strtoupper($method) !== 'GET')) {
            return new NestedArray([]);
        }

        try {
            return new NestedArray((array)Json::decode($content));
        } catch (InvalidDataException $exception) {
            throw new InvalidResponseException(
                'The answer of the service cannot be used. %s',
                1767267882,
                [$exception]
            );
        }
    }
}
