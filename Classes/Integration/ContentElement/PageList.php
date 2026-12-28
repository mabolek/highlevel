<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

/**
 * Creates the "pagination" variable for templates.
 */
final class PageList
{
    private const NEIGHBORS = 2;

    /**
     * @param \Closure(int): string $createUri Returns the address of a page
     */
    public static function create(int $currentPage, int $itemsPerPage, int $total, \Closure $createUri): array
    {
        $lastPage = self::getLastPage($itemsPerPage, $total);
        $pages = [];
        $previousNumber = 0;

        foreach (self::getVisibleNumbers($currentPage, $lastPage) as $number) {
            $pages[] = [
                'number' => $number,
                'uri' => $createUri($number),
                'isCurrent' => $number === $currentPage,
                'isAfterGap' => $number > $previousNumber + 1,
            ];
            $previousNumber = $number;
        }

        return [
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'itemsPerPage' => $itemsPerPage,
            'total' => $total,
            'previousUri' => $currentPage > 1 ? $createUri($currentPage - 1) : '',
            'nextUri' => $currentPage < $lastPage ? $createUri($currentPage + 1) : '',
            'pages' => $pages,
        ];
    }

    public static function getLastPage(int $itemsPerPage, int $total): int
    {
        return max(1, (int)ceil($total / $itemsPerPage));
    }

    /**
     * The first page, the last page, and the pages around the current one. A gap never hides just a single page.
     *
     * @return list<int>
     */
    private static function getVisibleNumbers(int $currentPage, int $lastPage): array
    {
        $start = max(1, $currentPage - self::NEIGHBORS);
        $end = min($lastPage, $currentPage + self::NEIGHBORS);

        if ($start <= 3) {
            $start = 1;
        }

        if ($end >= $lastPage - 2) {
            $end = $lastPage;
        }

        return array_values(array_unique([1, ...range($start, $end), $lastPage]));
    }
}
