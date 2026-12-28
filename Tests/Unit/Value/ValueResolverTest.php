<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\ValueResolver;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ValueResolverTest extends UnitTestCase
{
    use ContextTestTrait;

    #[Test]
    public function valuesAreResolvedOnAllLevels(): void
    {
        self::assertSame(
            ['a' => 'field value', 'b' => ['c' => 'field value', 'd' => true]],
            ValueResolver::resolveAll(
                ['a' => new FieldValue(), 'b' => ['c' => new FieldValue(), 'd' => true]],
                $this->createFieldContext()
            )
        );
    }

    #[Test]
    public function listCannotBeUsedAsText(): void
    {
        $this->expectExceptionCode(1767267830);

        ValueResolver::text(new Input('list'), $this->createElementContext(['list' => ['a']]));
    }
}
