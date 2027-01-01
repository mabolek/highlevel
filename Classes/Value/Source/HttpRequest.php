<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\HttpClient;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Sends a request and returns the response as it is, for example a file or a text.
 */
#[YamlValue('HttpRequest')]
final readonly class HttpRequest extends Request
{
    public function __construct(
        private HttpClient $http,
        string|ValueProvider $url,
        string $method = 'GET',
        array $urlVariables = [],
        array $query = [],
        array $json = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
        string|ValueProvider $body = '',
    ) {
        parent::__construct($url, $method, $urlVariables, $query, $json, $headers, $errorPath, $timeout, $body);
    }

    public function resolve(Context $context): string
    {
        return (string)$this->http->request(...$this->resolveArguments($context))->getBody();
    }
}
