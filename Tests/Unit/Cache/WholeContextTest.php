<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Cache;

use Mabolek\Highlevel\Cache\WholeContext;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class WholeContextTest extends UnitTestCase
{
    public static function differentContextDataProvider(): array
    {
        $request = new ServerRequest();
        $field = new FieldContext('tt_content', 'header', '1', 'a', ['uid' => 1], $request);
        $element = new ContentElementContext('tt_content', ['uid' => 1], $request, ['city' => 'Oslo'], '1', 1, 10);

        return [
            'table' => [$field, new FieldContext('pages', 'header', '1', 'a', ['uid' => 1], $request)],
            'field' => [$field, new FieldContext('tt_content', 'subheader', '1', 'a', ['uid' => 1], $request)],
            'uid' => [$field, new FieldContext('tt_content', 'header', '2', 'a', ['uid' => 1], $request)],
            'value' => [$field, new FieldContext('tt_content', 'header', '1', 'b', ['uid' => 1], $request)],
            'record' => [$field, new FieldContext('tt_content', 'header', '1', 'a', ['uid' => 2], $request)],
            'previous' => [$field, $field->withPrevious('b')],
            'input' => [
                $element,
                new ContentElementContext('tt_content', ['uid' => 1], $request, ['city' => 'Rome'], '1', 1, 10),
            ],
            'item ID' => [
                $element,
                new ContentElementContext('tt_content', ['uid' => 1], $request, ['city' => 'Oslo'], '2', 1, 10),
            ],
            'page number' => [
                $element,
                new ContentElementContext('tt_content', ['uid' => 1], $request, ['city' => 'Oslo'], '1', 2, 10),
            ],
            'items per page' => [
                $element,
                new ContentElementContext('tt_content', ['uid' => 1], $request, ['city' => 'Oslo'], '1', 1, 20),
            ],
        ];
    }

    #[Test]
    #[DataProvider('differentContextDataProvider')]
    public function everyDifferenceChangesTheKey(Context $context, Context $otherContext): void
    {
        $subject = new WholeContext();

        self::assertNotSame($subject->getCacheKeyPart($context), $subject->getCacheKeyPart($otherContext));
    }

    #[Test]
    public function requestIsNotPartOfTheKey(): void
    {
        $subject = new WholeContext();

        self::assertSame(
            $subject->getCacheKeyPart(new FieldContext('pages', 'title', '1', 'a', [], new ServerRequest('/a'))),
            $subject->getCacheKeyPart(new FieldContext('pages', 'title', '1', 'a', [], new ServerRequest('/b')))
        );
    }
}
