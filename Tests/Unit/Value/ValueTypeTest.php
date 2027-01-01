<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Value\ValueType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ValueTypeTest extends UnitTestCase
{
    public static function valueDataProvider(): array
    {
        return [
            'text' => ['a', ['string'], 'a'],
            'number' => [1.5, ['string'], '1.5'],
            'nothing' => [null, ['string', 'array'], ''],
            'list' => [[1], ['string', 'array'], [1]],
            'mixed' => [1.5, ['mixed'], 1.5],
        ];
    }

    #[Test]
    #[DataProvider('valueDataProvider')]
    public function acceptedValueIsConverted(mixed $value, array $types, mixed $expected): void
    {
        self::assertSame($expected, ValueType::convert($value, $types));
    }

    #[Test]
    public function fileStaysFile(): void
    {
        $file = self::createStub(File::class);

        self::assertSame($file, ValueType::convert($file, ['string', File::class]));
    }

    #[Test]
    public function fileDoesNotBecomeText(): void
    {
        $this->expectExceptionMessage('Expected text, but got a file.');

        ValueType::convert(self::createStub(File::class), ['string']);
    }

    #[Test]
    public function otherTypeThrowsException(): void
    {
        $this->expectExceptionMessage('Expected a list or an object or a file, but got text.');

        ValueType::convert('a', ['array', File::class]);
    }

    public static function typeDataProvider(): array
    {
        return [
            'text' => [static fn(string $a) => $a, ['string']],
            'numbers' => [static fn(int|float $a) => $a, ['string']],
            'optional' => [static fn(?array $a) => $a, ['array']],
            'several' => [static fn(string|File|null $a) => $a, [File::class, 'string']],
            'nothing' => [static fn($a) => $a, ['mixed']],
        ];
    }

    #[Test]
    #[DataProvider('typeDataProvider')]
    public function typeIsRead(\Closure $function, array $expected): void
    {
        $type = (new \ReflectionFunction($function))->getParameters()[0]->getType();

        self::assertSame($expected, ValueType::fromReflection($type, true));
    }

    #[Test]
    public function numbersCannotBeAskedFor(): void
    {
        $type = (new \ReflectionFunction(static fn(int $a) => $a))->getParameters()[0]->getType();

        self::assertFalse(ValueType::areSupported(ValueType::fromReflection($type, false)));
    }
}
