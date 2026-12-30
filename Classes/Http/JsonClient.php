<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Sends JSON, returns JSON, and turns every failure into an exception with a readable message.
 */
final readonly class JsonClient
{
    public function __construct(
        private RequestFactory $requestFactory,
        private LoggerInterface $logger,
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
     * If there is no answer at all, it throws a ConnectionException.
     *
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @throws HttpStatusException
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

        $method = strtoupper($method);
        $response = $this->send($method, $url, $options);

        $status = $response->getStatusCode();
        $body = (string)$response->getBody();

        if ($status >= 400) {
            $detail = $errorPath === '' ? null : (new JsonResult((array)json_decode($body, true)))->find($errorPath);

            throw new HttpStatusException(
                'The service answered with status ' . $status . (is_string($detail) ? ': ' . $detail : '.'),
                $status
            );
        }

        // Services that receive data often have nothing to say.
        if ($body === '' && ($status === 204 || $method !== 'GET')) {
            return new JsonResult([]);
        }

        try {
            return new JsonResult((array)json_decode($body, true, flags: JSON_THROW_ON_ERROR));
        } catch (\JsonException) {
            throw new InvalidResponseException('The answer of the service is not JSON.', 1767267882);
        }
    }

    /**
     * Never passes on the original exception, because its message contains the address, and that can contain a key.
     *
     * @throws ConnectionException
     */
    private function send(string $method, string $url, array $options): ResponseInterface
    {
        try {
            return $this->requestFactory->request($url, $method, $options);
        } catch (GuzzleException | MalformedUriException $exception) {
            $handlerContext = $exception instanceof ConnectException || $exception instanceof RequestException
                ? $exception->getHandlerContext()
                : [];

            $this->logger->error('No answer from {host}: {reason}', [
                'host' => (string)parse_url($url, PHP_URL_HOST),
                'reason' => $handlerContext['error'] ?? get_debug_type($exception),
            ]);

            throw new ConnectionException('The service could not be reached.', 1767267883);
        }
    }
}
