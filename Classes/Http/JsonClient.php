<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use GuzzleHttp\RequestOptions;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Sends JSON, returns JSON, and turns every failure into an exception with a readable message.
 */
final readonly class JsonClient
{
    public function __construct(
        private RequestFactory $requestFactory,
    ) {
    }

    public function get(
        string $url,
        array $query = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
    ): JsonResult {
        return $this->request('GET', $url, query: $query, headers: $headers, errorPath: $errorPath, timeout: $timeout);
    }

    public function post(string $url, array $json, array $headers = [], string $errorPath = ''): JsonResult
    {
        return $this->request('POST', $url, json: $json, headers: $headers, errorPath: $errorPath);
    }

    /**
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @throws HttpStatusException
     */
    public function request(
        string $method,
        string $url,
        array $query = [],
        array $json = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
    ): JsonResult {
        $options = [
            RequestOptions::HEADERS => $headers,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => $timeout,
        ];

        // Set only when used, because an empty query option would remove a query string that is part of the URL.
        if ($query !== []) {
            $options[RequestOptions::QUERY] = $query;
        }

        if ($json !== []) {
            $options[RequestOptions::JSON] = $json;
        }

        $response = $this->requestFactory->request($url, strtoupper($method), $options);

        $status = $response->getStatusCode();
        $result = new JsonResult((array)json_decode((string)$response->getBody(), true));

        if ($status >= 400) {
            $detail = $errorPath === '' ? null : $result->find($errorPath);

            throw new HttpStatusException(
                'The service answered with status ' . $status . (is_string($detail) ? ': ' . $detail : '.'),
                $status
            );
        }

        return $result;
    }
}
