<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\FieldContext;
use TYPO3\CMS\Core\Http\ServerRequest;

trait ContextTestTrait
{
    private function createFieldContext(string $value = 'field value'): FieldContext
    {
        return new FieldContext('tt_content', 'header', '1', $value, ['uid' => 1], new ServerRequest());
    }

    private function createElementContext(
        array $input = [],
        string $itemId = '',
        int $pageNumber = 1,
        int $itemsPerPage = 0,
    ): ContentElementContext {
        return new ContentElementContext(
            'tt_content',
            ['uid' => 1],
            new ServerRequest(),
            $input,
            $itemId,
            $pageNumber,
            $itemsPerPage
        );
    }
}
