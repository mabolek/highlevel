<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Pagination\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\Pagination\PageNumber;
use Mabolek\Highlevel\Value\Source\Pagination\PageOffset;
use Mabolek\Highlevel\Value\ValueProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ElementValuesTest extends UnitTestCase
{
    use ContextTestTrait;

    public static function valueDataProvider(): array
    {
        return [
            'input' => [new Input('city'), 'Oslo'],
            'missing input' => [new Input('unknown'), ''],
            'item ID' => [new ItemId(), '42'],
            'items per page' => [new ItemsPerPage(), 10],
            'page number' => [new PageNumber(), 3],
            'page number starting with zero' => [new PageNumber(0), 2],
            'page offset' => [new PageOffset(), 20],
        ];
    }

    #[Test]
    #[DataProvider('valueDataProvider')]
    public function valueComesFromContext(ValueProvider $value, mixed $expected): void
    {
        self::assertSame($expected, $value->resolve($this->createElementContext(['city' => 'Oslo'], '42', 3, 10)));
    }
}
