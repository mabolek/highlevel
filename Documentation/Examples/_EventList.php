<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Attribute\ContentElement;
use Mabolek\Highlevel\Attribute\Detail;
use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Http\JsonClient;

#[ContentElement(
    'eventList',
    label: 'Event List',
    fields: [
        'city' => ['label' => 'City', 'type' => 'input', 'required' => true],
    ],
    detail: new Detail(identifier: 'id', title: 'name', data: SingleEvent::class),
)]
final readonly class EventList
{
    public function __construct(
        private JsonClient $http,
    ) {}

    public function __invoke(ElementContext $context): array
    {
        $events = $this->http->get(
            'https://api.example.com/events',
            ['city' => $context->input['city'], 'limit' => 100],
            timeout: 5,
        )->get('events');

        return array_values(array_filter($events, static fn(array $event): bool => $event['name'] !== ''));
    }
}
