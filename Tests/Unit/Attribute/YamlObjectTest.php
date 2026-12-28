<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Attribute;

use Mabolek\Highlevel\Attribute\YamlObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class YamlObjectTest extends UnitTestCase
{
    public static function validNameDataProvider(): array
    {
        return ['simple' => ['TitleCase'], 'with prefix' => ['my:TitleCase'], 'with dot' => ['my.title-case_2']];
    }

    #[Test]
    #[DataProvider('validNameDataProvider')]
    public function validNameIsAccepted(string $name): void
    {
        self::assertSame($name, (new YamlObject($name))->name);
    }

    public static function invalidNameDataProvider(): array
    {
        return ['empty' => [''], 'space' => ['Title Case'], 'exclamation mark' => ['!TitleCase'], 'digit' => ['2x']];
    }

    #[Test]
    #[DataProvider('invalidNameDataProvider')]
    public function invalidNameThrowsException(string $name): void
    {
        $this->expectExceptionCode(1767267821);

        new YamlObject($name);
    }
}
