<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use Mabolek\Highlevel\Data\InvalidDataException;
use Mabolek\Highlevel\Data\NestedArray;
use Mabolek\Highlevel\Data\Xml;

/**
 * Sends XML, returns XML, and turns every failure into an exception with a readable message. See Xml for the names.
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
     * @param array $data Is sent as XML. Has one key, which is the name of the outermost element.
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds. TYPO3 has no limit by default, so a slow service could block the site.
     * @param list<string> $lists Names of elements that can occur several times, see Xml
     * @throws InvalidResponseException
     */
    public function request(
        string $method,
        string $url,
        array $query = [],
        array $data = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
        array $lists = [],
    ): NestedArray {
        $body = '';

        if (!in_array($data, [[], '', null], true)) {
            $body = Xml::encode($data);
            $headers = HttpClient::addContentType($headers, 'application/xml');
        }

        $response = $this->httpClient->request($method, $url, $query, $body, $headers, $errorPath, $timeout);
        $content = (string)$response->getBody();

        // Services that receive data often have nothing to say.
        if ($content === '' && ($response->getStatusCode() === 204 || strtoupper($method) !== 'GET')) {
            return new NestedArray([]);
        }

        try {
            return new NestedArray(Xml::decode($content, $lists));
        } catch (InvalidDataException $exception) {
            throw new InvalidResponseException(
                'The answer of the service cannot be used. %s',
                1767267882,
                [$exception]
            );
        }
    }
}
