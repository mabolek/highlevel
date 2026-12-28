<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Http\JsonClient;
use Mabolek\Highlevel\Integration\ContentElement\ListContentElement;
use Mabolek\Highlevel\Integration\ContentElement\SingleView;

#[ListContentElement(
    'eventList',
    label: 'Event List',
    fields: [
        'city' => ['label' => 'City', 'type' => 'input', 'required' => true],
    ],
    singleView: new SingleView(identifier: 'id', title: 'name', value: SingleEvent::class),
)]
final readonly class EventList
{
    public function __construct(
        private JsonClient $http,
    ) {}

    public function __invoke(ContentElementContext $context): array
    {
        $events = $this->http->get(
            'https://api.example.com/events',
            ['city' => $context->getInput()['city'], 'limit' => 100],
            timeout: 5,
        )->get('events');

        return array_values(array_filter($events, static fn(array $event): bool => $event['name'] !== ''));
    }
}
