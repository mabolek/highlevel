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
     * @param int $timeout In seconds
     * @return string The content of the file
     * @throws HttpStatusException
     * @throws \RuntimeException
     */
    public function download(string $url, array $headers = [], int $timeout = 30): string
    {
        // The address can come from a service, so it could also be something like "file:///etc/passwd".
        if (preg_match('#^https?://#i', $url) !== 1) {
            throw new \RuntimeException('Only addresses with http or https can be downloaded.', 1767267912);
        }

        $response = $this->send('GET', $url, [
            RequestOptions::HEADERS => $headers,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => $timeout,
        ]);
        $status = $response->getStatusCode();

        if ($status >= 400) {
            throw new HttpStatusException('The service answered with status ' . $status . '.', $status);
        }

        return (string)$response->getBody();
    }

    /**
     * Never passes on the original exception, because its message contains the address, and that can contain a key.
     *
     * @throws ConnectionException
     */
    public function send(string $method, string $url, array $options): ResponseInterface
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
