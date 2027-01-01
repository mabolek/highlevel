<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source\Request;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueType;

/**
 * What all requests have in common. They only differ in the format in which they send and read data. $url, $data, and
 * any value in $urlVariables, $query, $data, and $headers can be another ValueProvider, including another request.
 *
 * In YAML, "cache" with "lifetime" and "stale" can be set as well. ValueConverter then wraps the request in a Cache.
 */
abstract readonly class Request implements ValueProvider
{
    /**
     * @param array<string, mixed> $urlVariables Replaces "{name}" in the URL with an encoded value
     * @param string $errorPath Dot-delimited path to the error message in a failed response
     * @param int $timeout In seconds
     */
    public function __construct(
        private string|ValueProvider $url,
        private string $method = 'GET',
        private array $urlVariables = [],
        private array $query = [],
        private mixed $data = '',
        private array $headers = [],
        private string $errorPath = '',
        private int $timeout = 30,
    ) {
    }

    /**
     * The arguments that HttpClient, JsonClient, and XmlClient share
     *
     * @param list<string> $dataTypes What can be sent, see ValueType
     * @return array{
     *     method: string,
     *     url: string,
     *     query: array,
     *     headers: array,
     *     errorPath: string,
     *     timeout: int,
     *     data?: mixed
     * }
     */
    protected function resolveArguments(Context $context, array $dataTypes): array
    {
        $arguments = [
            'method' => $this->method,
            'url' => $this->buildUrl($context),
            'query' => ValueResolver::resolveAll($this->query, $context),
            'headers' => ValueResolver::resolveAll($this->headers, $context),
            'errorPath' => $this->errorPath,
            'timeout' => $this->timeout,
        ];

        // Without data, the clients have the right kind of nothing.
        return in_array($this->data, ['', []], true)
            ? $arguments
            : [...$arguments, 'data' => ValueType::convert(ValueResolver::resolve($this->data, $context), $dataTypes)];
    }

    private function buildUrl(Context $context): string
    {
        $replacements = [];

        foreach ($this->urlVariables as $name => $value) {
            $value = ValueResolver::text($value, $context);

            // Encoding does not change dots, and "/events/.." would lead to a different address.
            if (in_array($value, ['', '.', '..'], true)) {
                throw new LocalizedException(
                    '"%s" cannot be used for "{%s}" in the URL.',
                    1767267831,
                    [$value, $name]
                );
            }

            $replacements['{' . $name . '}'] = rawurlencode($value);
        }

        return strtr(ValueResolver::text($this->url, $context), $replacements);
    }
}
