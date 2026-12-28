<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

/**
 * Gives the items of a #[ListContentElement] their own single view pages.
 */
final readonly class SingleView
{
    /**
     * @param string $identifier The key in each item that identifies it in the URL
     * @param string $title The key in an item to use as the page title
     * @param class-string|'' $value An invokable class that fetches one item. By default, it is taken from the list.
     * @param string $template Template name. Default: the name of the list template followed by "SingleView"
     */
    public function __construct(
        public string $identifier = 'id',
        public string $title = '',
        public string $value = '',
        public string $template = '',
    ) {
    }
}
