<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Integration\ContentElement;

use Mabolek\Highlevel\Integration\ContentElement\ItemContentElement;
use Mabolek\Highlevel\Integration\ContentElement\ListContentElement;
use Mabolek\Highlevel\Integration\ContentElement\Pagination;
use Mabolek\Highlevel\Integration\ContentElement\SingleView;
use Mabolek\Highlevel\Value\Source\Input;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ContentElementTest extends UnitTestCase
{
    #[Test]
    public function templateNamesFollowElementName(): void
    {
        $element = (new ListContentElement('upcomingEvents', 'Events', singleView: new SingleView()))->toArray();

        self::assertSame('UpcomingEvents', $element['template']);
        self::assertSame('UpcomingEventsSingleView', $element['singleView']['template']);
    }

    #[Test]
    public function singleViewTemplateFollowsCustomTemplateName(): void
    {
        $element = new ListContentElement('events', 'Events', singleView: new SingleView(), template: 'Custom');

        self::assertSame('CustomSingleView', $element->toArray()['singleView']['template']);
    }

    #[Test]
    public function onlyListsAreMarkedAsList(): void
    {
        self::assertFalse((new ItemContentElement('weather', 'Weather'))->toArray()['isList']);
        self::assertTrue((new ListContentElement('events', 'Events'))->toArray()['isList']);
    }

    #[Test]
    public function bothKindsHaveTheSameConfiguration(): void
    {
        self::assertSame(
            array_keys((new ItemContentElement('weather', 'Weather'))->toArray()),
            array_keys((new ListContentElement('events', 'Events'))->toArray())
        );
    }

    public static function invalidArgumentsDataProvider(): array
    {
        $field = ['label' => 'A', 'type' => 'input'];

        return [
            'name in uppercase' => [['name' => 'Events'], 1767267832],
            'name with underscore' => [['name' => 'my_events'], 1767267832],
            'field without type' => [['fields' => ['a' => ['label' => 'A']]], 1767267833],
            'field without label' => [['fields' => ['a' => ['type' => 'input']]], 1767267833],
            'reserved field name' => [['fields' => ['singleViewPage' => $field]], 1767267833],
            'items per page from unknown field' => [
                ['pagination' => new Pagination(new Input('b')), 'fields' => ['a' => $field]],
                1767267862,
            ],
            'single items cannot be found' => [
                ['pagination' => new Pagination(items: 'items', total: 'total'), 'singleView' => new SingleView()],
                1767267863,
            ],
        ];
    }

    #[Test]
    #[DataProvider('invalidArgumentsDataProvider')]
    public function invalidArgumentsThrowException(array $arguments, int $expectedCode): void
    {
        $this->expectExceptionCode($expectedCode);

        new ListContentElement(...['name' => 'events', 'label' => 'Events', ...$arguments]);
    }
}
