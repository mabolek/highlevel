<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\HttpClient;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * The content of a file on the web. For the JSON response of a service, use RestRequest.
 */
#[YamlValue('Download')]
final readonly class Download implements ValueProvider
{
    /**
     * @param array<string, mixed> $headers
     * @param int $timeout In seconds
     */
    public function __construct(
        private HttpClient $http,
        private string|ValueProvider $url,
        private array $headers = [],
        private int $timeout = 30,
    ) {
    }

    public function resolve(Context $context): string
    {
        return $this->http->download(
            ValueResolver::text($this->url, $context),
            ValueResolver::resolveAll($this->headers, $context),
            $this->timeout
        );
    }
}
