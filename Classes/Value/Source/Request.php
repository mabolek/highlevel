<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;

/**
 * What all requests have in common. They only differ in what they do with the answer. $url, $body, and any value in
 * $urlVariables, $query, $json, and $headers can be another ValueProvider, including another request.
 *
 * In YAML, "cache" with "lifetime" and "stale" can be set as well. ValueConverter then wraps the request in a Cache.
 */
abstract readonly class Request implements ValueProvider
{
    /**
     * @param array<string, mixed> $urlVariables Replaces "{name}" in the URL with an encoded value
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds
     * @param string|ValueProvider $body Sent as it is, instead of $json
     */
    public function __construct(
        private string|ValueProvider $url,
        private string $method = 'GET',
        private array $urlVariables = [],
        private array $query = [],
        private array $json = [],
        private array $headers = [],
        private string $errorPath = '',
        private int $timeout = 30,
        private string|ValueProvider $body = '',
    ) {
    }

    /**
     * The arguments that HttpClient, JsonClient, and XmlClient share
     *
     * @return array{
     *     method: string,
     *     url: string,
     *     query: array,
     *     json: array,
     *     headers: array,
     *     errorPath: string,
     *     timeout: int,
     *     body: string
     * }
     */
    protected function resolveArguments(Context $context): array
    {
        return [
            'method' => $this->method,
            'url' => $this->buildUrl($context),
            'query' => ValueResolver::resolveAll($this->query, $context),
            'json' => ValueResolver::resolveAll($this->json, $context),
            'headers' => ValueResolver::resolveAll($this->headers, $context),
            'errorPath' => $this->errorPath,
            'timeout' => $this->timeout,
            'body' => ValueResolver::text($this->body, $context),
        ];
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
