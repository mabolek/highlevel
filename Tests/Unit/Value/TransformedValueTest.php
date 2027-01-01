<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Precondition;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Transform\Trim;
use Mabolek\Highlevel\Value\TransformedValue;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueTransformer;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TransformedValueTest extends UnitTestCase
{
    use ContextTestTrait;

    #[Test]
    public function valueIsConvertedForTransformer(): void
    {
        $value = new TransformedValue(new Trim(), new Input('limit'), ['string']);

        self::assertSame('5', $value->resolve($this->createElementContext(['limit' => 5])));
    }

    #[Test]
    public function wrongTypeThrowsException(): void
    {
        $this->expectExceptionMessage('Expected text, but got a list or an object.');

        (new TransformedValue(new Trim(), new Input('list'), ['string']))
            ->resolve($this->createElementContext(['list' => []]));
    }

    #[Test]
    public function preconditionIsCheckedBeforeValueIsLoaded(): void
    {
        $value = $this->createMock(ValueProvider::class);
        $value->expects(self::never())->method('resolve');

        $transformer = new class () implements ValueTransformer, Precondition {
            public function __invoke(mixed $value): mixed
            {
                return $value;
            }

            public function checkPrecondition(Context $context): void
            {
                throw new \RuntimeException('Not possible', 1);
            }
        };

        $this->expectExceptionCode(1);

        (new TransformedValue($transformer, $value, ['mixed']))->resolve($this->createFieldContext());
    }
}
