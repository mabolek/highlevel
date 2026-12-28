<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Http\JsonClient;

final readonly class SingleEvent
{
    public function __construct(
        private JsonClient $http,
    ) {}

    public function __invoke(ContentElementContext $context): array
    {
        return $this->http->get(
            'https://api.example.com/events/' . rawurlencode($context->getItemId()),
            timeout: 5,
        )->get();
    }
}
