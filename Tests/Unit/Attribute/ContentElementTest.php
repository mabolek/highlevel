<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Attribute;

use Mabolek\Highlevel\Attribute\ContentElement;
use Mabolek\Highlevel\Attribute\Detail;
use Mabolek\Highlevel\Attribute\Pagination;
use Mabolek\Highlevel\Value\Input;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ContentElementTest extends UnitTestCase
{
    #[Test]
    public function templateNamesFollowElementName(): void
    {
        $element = (new ContentElement('upcomingEvents', 'Events', detail: new Detail()))->toArray();

        self::assertSame('UpcomingEvents', $element['template']);
        self::assertSame('UpcomingEventsDetail', $element['detail']['template']);
    }

    #[Test]
    public function detailTemplateFollowsCustomTemplateName(): void
    {
        $element = (new ContentElement('events', 'Events', detail: new Detail(), template: 'Custom'))->toArray();

        self::assertSame('CustomDetail', $element['detail']['template']);
    }

    #[Test]
    public function dataIsSingleItemByDefault(): void
    {
        self::assertFalse((new ContentElement('weather', 'Weather'))->toArray()['list']);
    }

    #[Test]
    public function detailAndPaginationImplyList(): void
    {
        self::assertTrue((new ContentElement('events', 'Events', detail: new Detail()))->toArray()['list']);
        self::assertTrue((new ContentElement('events', 'Events', pagination: new Pagination()))->toArray()['list']);
    }

    public static function invalidArgumentsDataProvider(): array
    {
        $field = ['label' => 'A', 'type' => 'input'];

        return [
            'name in uppercase' => [['name' => 'Events'], 1767267832],
            'name with underscore' => [['name' => 'my_events'], 1767267832],
            'field without type' => [['fields' => ['a' => ['label' => 'A']]], 1767267833],
            'field without label' => [['fields' => ['a' => ['type' => 'input']]], 1767267833],
            'reserved field name' => [['fields' => ['detailPage' => $field]], 1767267833],
            'items per page from unknown field' => [
                ['pagination' => new Pagination(new Input('b')), 'fields' => ['a' => $field]],
                1767267862,
            ],
            'single items cannot be found' => [
                ['pagination' => new Pagination(items: 'items', total: 'total'), 'detail' => new Detail()],
                1767267863,
            ],
        ];
    }

    #[Test]
    #[DataProvider('invalidArgumentsDataProvider')]
    public function invalidArgumentsThrowException(array $arguments, int $expectedCode): void
    {
        $this->expectExceptionCode($expectedCode);

        new ContentElement(...['name' => 'events', 'label' => 'Events', ...$arguments]);
    }
}
