<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Attribute\ContentElement;
use Mabolek\Highlevel\Cache\DataCache;
use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Http\JsonClient;

#[ContentElement('weather', label: 'Weather', fields: ['city' => ['label' => 'City', 'type' => 'input']])]
final readonly class Weather
{
    public function __construct(
        private JsonClient $http,
        private DataCache $cache,
    ) {
    }

    public function __invoke(ElementContext $context): array
    {
        $city = $context->input['city'];

        return $this->cache->remember(
            'highlevel-test-weather-' . $city,
            300,
            fn(): array => $this->http->get('https://service.example.com/weather', ['city' => $city])->data,
            context: $context,
        );
    }
}
