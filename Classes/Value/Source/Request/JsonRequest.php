<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source\Request;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\JsonClient;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Sends a request and returns the JSON response, or the part of it at $responsePath.
 */
#[YamlValue('JsonRequest')]
final readonly class JsonRequest extends Request
{
    public function __construct(
        private JsonClient $http,
        string|ValueProvider $url,
        private string $responsePath = '',
        string $method = 'GET',
        array $urlVariables = [],
        array $query = [],
        mixed $data = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
    ) {
        parent::__construct($url, $method, $urlVariables, $query, $data, $headers, $errorPath, $timeout);
    }

    public function resolve(Context $context): mixed
    {
        return $this->http->request(...$this->resolveArguments($context, ['mixed']))->get($this->responsePath);
    }
}
