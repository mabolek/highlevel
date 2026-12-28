<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\JsonClient;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlObject;

/**
 * Sends a request and returns the JSON response, or the part of it at $responsePath. $url and any value in
 * $urlVariables, $query, $json, and $headers can be another ValueProvider, including another RestRequest.
 *
 * In YAML, "cache" with "lifetime" and "stale" can be set as well. YamlPass then wraps the request in a Cache.
 */
#[YamlObject('RestRequest')]
final readonly class RestRequest implements ValueProvider
{
    /**
     * @param array<string, mixed> $urlVariables Replaces "{name}" in the URL with an encoded value
     * @param int $timeout In seconds
     */
    public function __construct(
        private JsonClient $http,
        private string|ValueProvider $url,
        private string $responsePath = '',
        private string $method = 'GET',
        private array $urlVariables = [],
        private array $query = [],
        private array $json = [],
        private array $headers = [],
        private string $errorPath = '',
        private int $timeout = 30,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        return $this->http->request(
            $this->method,
            $this->buildUrl($context),
            query: ValueResolver::resolveAll($this->query, $context),
            json: ValueResolver::resolveAll($this->json, $context),
            headers: ValueResolver::resolveAll($this->headers, $context),
            errorPath: $this->errorPath,
            timeout: $this->timeout,
        )->get($this->responsePath);
    }

    private function buildUrl(Context $context): string
    {
        $replacements = [];

        foreach ($this->urlVariables as $name => $value) {
            $value = ValueResolver::text($value, $context);

            // Encoding does not change dots, and "/events/.." would lead to a different address.
            if (in_array($value, ['', '.', '..'], true)) {
                throw new \RuntimeException(
                    '"' . $value . '" cannot be used for "{' . $name . '}" in the URL.',
                    1767267831
                );
            }

            $replacements['{' . $name . '}'] = rawurlencode($value);
        }

        return strtr(ValueResolver::text($this->url, $context), $replacements);
    }
}
