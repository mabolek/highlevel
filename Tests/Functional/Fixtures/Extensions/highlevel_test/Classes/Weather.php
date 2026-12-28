<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Cache\DataCache;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Http\JsonClient;
use Mabolek\Highlevel\Integration\ContentElement\ItemContentElement;

#[ItemContentElement('weather', label: 'Weather', fields: ['city' => ['label' => 'City', 'type' => 'input']])]
final readonly class Weather
{
    public function __construct(
        private JsonClient $http,
        private DataCache $cache,
    ) {
    }

    public function __invoke(ContentElementContext $context): array
    {
        $city = $context->getInput()['city'];

        return $this->cache->remember(
            'highlevel-test-weather-' . $city,
            300,
            fn(): array => $this->http->get('https://service.example.com/weather', ['city' => $city])->get(),
            context: $context,
        );
    }
}
