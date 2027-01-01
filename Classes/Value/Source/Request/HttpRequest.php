<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source\Request;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Http\HttpClient;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Resource\File;

/**
 * Sends a request and returns the response as it is, for example a file or a text. The data is also sent as it is, but
 * an array is sent like a form on a website.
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
        string|array|ValueProvider $data = '',
        array $headers = [],
        string $errorPath = '',
        int $timeout = 30,
    ) {
        parent::__construct($url, $method, $urlVariables, $query, $data, $headers, $errorPath, $timeout);
    }

    public function resolve(Context $context): string
    {
        $arguments = $this->resolveArguments($context, ['string', 'array', File::class]);

        if (($arguments['data'] ?? null) instanceof File) {
            $arguments['data'] = $arguments['data']->getContents();
        }

        return (string)$this->http->request(...$arguments)->getBody();
    }
}
