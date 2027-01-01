<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\XmlClient;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Sends a request and returns the XML response as an array, or the part of it at $responsePath. See XmlParser for the
 * names in the array.
 */
#[YamlValue('XmlRequest')]
final readonly class XmlRequest extends Request
{
    /**
     * @param list<string> $lists Names of elements that can occur several times
     */
    public function __construct(
        private XmlClient $http,
        string|ValueProvider $url,
        private string $responsePath = '',
        string $method = 'GET',
        array $urlVariables = [],
        array $query = [],
        array $json = [],
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
        string|ValueProvider $body = '',
        private array $lists = [],
    ) {
        parent::__construct($url, $method, $urlVariables, $query, $json, $headers, $errorPath, $timeout, $body);
    }

    public function resolve(Context $context): mixed
    {
        $data = $this->http->request(...$this->resolveArguments($context), lists: $this->lists);
        $path = explode('.', $this->responsePath);
        $name = array_pop($path);

        // XML has no empty lists. The elements are just not there.
        if (in_array($name, $this->lists, true) && $data->find($this->responsePath) === null) {
            $data->get(implode('.', $path));

            return [];
        }

        return $data->get($this->responsePath);
    }
}
