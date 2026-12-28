<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Integration\ContentElement;

use Mabolek\Highlevel\Integration\ContentElement\PageList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PageListTest extends UnitTestCase
{
    public static function visiblePagesDataProvider(): array
    {
        return [
            'one page' => [1, 1, '[1]'],
            'few pages' => [1, 5, '[1] 2 3 4 5'],
            'gap at the end' => [1, 20, '[1] 2 3 … 20'],
            'no gap for a single page at the start' => [5, 20, '1 2 3 4 [5] 6 7 … 20'],
            'gap at the start' => [6, 20, '1 … 4 5 [6] 7 8 … 20'],
            'no gap for a single page at the end' => [16, 20, '1 … 14 15 [16] 17 18 19 20'],
            'last page' => [20, 20, '1 … 18 19 [20]'],
        ];
    }

    #[Test]
    #[DataProvider('visiblePagesDataProvider')]
    public function pagesAroundCurrentPageAreVisible(int $currentPage, int $lastPage, string $expected): void
    {
        $pagination = PageList::create($currentPage, 10, $lastPage * 10, static fn(int $page): string => '/' . $page);

        $visible = array_map(
            static fn(array $page): string => ($page['isAfterGap'] ? '… ' : '')
                . ($page['isCurrent'] ? '[' . $page['number'] . ']' : $page['number']),
            $pagination['pages']
        );

        self::assertSame($expected, implode(' ', $visible));
    }

    #[Test]
    public function neighboringPagesAreLinked(): void
    {
        $createUri = static fn(int $page): string => '/' . $page;

        $first = PageList::create(1, 10, 25, $createUri);
        $middle = PageList::create(2, 10, 25, $createUri);
        $last = PageList::create(3, 10, 25, $createUri);

        self::assertSame(['', '/2'], [$first['previousUri'], $first['nextUri']]);
        self::assertSame(['/1', '/3'], [$middle['previousUri'], $middle['nextUri']]);
        self::assertSame(['/2', ''], [$last['previousUri'], $last['nextUri']]);
    }

    public static function lastPageDataProvider(): array
    {
        return [
            'no items' => [10, 0, 1],
            'full page' => [10, 10, 1],
            'one more' => [10, 11, 2],
        ];
    }

    #[Test]
    #[DataProvider('lastPageDataProvider')]
    public function lastPageIsCalculated(int $itemsPerPage, int $total, int $expected): void
    {
        self::assertSame($expected, PageList::getLastPage($itemsPerPage, $total));
    }

    #[Test]
    public function veryLongListsOnlyCreateVisiblePages(): void
    {
        $calls = 0;

        PageList::create(500, 1, 1_000_000, static function (int $page) use (&$calls): string {
            $calls++;

            return '/' . $page;
        });

        self::assertLessThan(12, $calls);
    }
}
