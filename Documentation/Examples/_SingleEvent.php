<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Http\JsonClient;

final readonly class SingleEvent
{
    public function __construct(
        private JsonClient $http,
    ) {}

    public function __invoke(ElementContext $context): array
    {
        return $this->http->get(
            'https://api.example.com/events/' . rawurlencode($context->itemId),
            timeout: 5,
        )->data;
    }
}
