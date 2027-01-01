<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\RequestOptions;
use Mabolek\Highlevel\Data\NestedArray;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Sends requests without telling anybody but the TYPO3 log what went wrong.
 */
final readonly class HttpClient
{
    public function __construct(
        private RequestFactory $requestFactory,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * If there is no answer at all, it throws a ConnectionException.
     *
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @param string $body Sent as it is, instead of $json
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
        string $body = '',
    ): ResponseInterface {
        $options = [
            RequestOptions::HEADERS => $headers,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => $timeout,
        ];

        // Set only when used, because an empty query option would remove a query string that is part of the URL.
        if ($query !== []) {
            $options[RequestOptions::QUERY] = $query;
        }

        if ($body !== '') {
            $options[RequestOptions::BODY] = $body;
        } elseif ($json !== []) {
            $options[RequestOptions::JSON] = $json;
        }

        $response = $this->send(strtoupper($method), $url, $options);
        $status = $response->getStatusCode();

        if ($status >= 400) {
            $detail = $errorPath === '' ? null : $this->findError((string)$response->getBody(), $errorPath);

            throw new HttpStatusException(
                'The service answered with status ' . $status . (is_string($detail) ? ': ' . $detail : '.'),
                $status
            );
        }

        return $response;
    }

    /**
     * Never passes on the original exception, because its message contains the address, and that can contain a key.
     *
     * @throws ConnectionException
     * @throws \RuntimeException
     */
    private function send(string $method, string $url, array $options): ResponseInterface
    {
        // The address can come from a service, so it could also be something like "file:///etc/passwd".
        if (preg_match('#^https?://#i', $url) !== 1) {
            throw new \RuntimeException('Only addresses with http or https can be used.', 1767267912);
        }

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

    /**
     * Services often describe errors in JSON, even if they normally answer with something else.
     */
    private function findError(string $body, string $path): mixed
    {
        $data = json_decode($body, true);

        if (!is_array($data)) {
            try {
                $data = XmlParser::parse($body);
            } catch (InvalidResponseException) {
                return null;
            }
        }

        return (new NestedArray($data))->find($path);
    }
}
