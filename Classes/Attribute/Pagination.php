<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Attribute;

use Mabolek\Highlevel\Value\Input;

/**
 * Splits the list of a #[ContentElement] into pages.
 *
 * By default, the data contains all items, and Highlevel picks those for the current page. If $total is set, the data
 * contains the items of the current page only.
 */
final readonly class Pagination
{
    /**
     * @param int|Input $itemsPerPage A number, or the input field that contains it
     * @param string $items Path to the list in the data. By default, the data is the list.
     * @param string $total Path to the number of all items in the data
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public int|Input $itemsPerPage = 10,
        public string $items = '',
        public string $total = '',
    ) {
        if (is_int($itemsPerPage) && $itemsPerPage < 1) {
            throw new \InvalidArgumentException('"itemsPerPage" must be at least 1.', 1767267860);
        }

        if ($total !== '' && $items === '') {
            throw new \InvalidArgumentException(
                '"total" also needs "items", the path to the list. Do not use "responsePath" in the request.',
                1767267861
            );
        }
    }
}
