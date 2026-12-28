<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Cache\DataCache;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Http\JsonClient;
use Mabolek\Highlevel\Integration\ContentElement\ItemContentElement;

#[ItemContentElement(
    'weather',
    label: 'Weather',
    description: 'The current weather in a city',
    fields: [
        'city' => ['label' => 'City', 'type' => 'input', 'required' => true],
    ],
    cacheLifetime: 600,
)]
final readonly class Weather
{
    public function __construct(
        private JsonClient $http,
        private DataCache $cache,
    ) {}

    public function __invoke(ContentElementContext $context): array
    {
        $city = $context->getInput()['city'];

        return $this->cache->remember(
            'weather-' . $city,
            600,
            fn(): array => $this->http->get('https://api.example.com/weather', ['city' => $city], timeout: 5)->get(),
            stale: 7200,
            context: $context,
        );
    }
}
