<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Data;

use Mabolek\Highlevel\Data\NestedArray;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class NestedArrayTest extends UnitTestCase
{
    private NestedArray $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new NestedArray(['data' => ['name' => 'Concert', 'price' => 12, 'tags' => ['a', 'b']]]);
    }

    #[Test]
    public function getReturnsEverythingForEmptyPath(): void
    {
        self::assertSame($this->subject->get(), $this->subject->get(''));
    }

    #[Test]
    public function getReturnsValueAtPath(): void
    {
        self::assertSame(['a', 'b'], $this->subject->get('data.tags'));
    }

    #[Test]
    public function getThrowsExceptionForUnknownPath(): void
    {
        $this->expectExceptionCode(1767267810);

        $this->subject->get('data.unknown');
    }

    #[Test]
    public function findReturnsNullForUnknownPath(): void
    {
        self::assertNull($this->subject->find('data.unknown'));
    }

    public static function stringDataProvider(): array
    {
        return [
            'text' => ['data.name', 'Concert'],
            'number' => ['data.price', '12'],
        ];
    }

    #[Test]
    #[DataProvider('stringDataProvider')]
    public function stringReturnsTextAndNumbers(string $path, string $expected): void
    {
        self::assertSame($expected, $this->subject->string($path));
    }

    #[Test]
    public function stringThrowsExceptionForLists(): void
    {
        $this->expectExceptionCode(1767267809);

        $this->subject->string('data.tags');
    }
}
