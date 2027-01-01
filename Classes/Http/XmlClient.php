<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Data\NestedArray;

/**
 * Returns XML as an array, and turns every failure into an exception with a readable message.
 */
final readonly class XmlClient
{
    public function __construct(
        private HttpClient $httpClient,
    ) {
    }

    /**
     * If there is no answer at all, it throws a ConnectionException.
     *
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @param string $body Sent as it is, instead of $json
     * @param list<string> $lists Names of elements that can occur several times, see XmlParser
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
        string $body = '',
        array $lists = [],
    ): NestedArray {
        // A body is usually XML as well, and many services insist on the header.
        if ($body !== '' && !isset(array_change_key_case($headers)['content-type'])) {
            $headers['Content-Type'] = 'application/xml';
        }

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

        return new NestedArray(XmlParser::parse($content, $lists));
    }
}
