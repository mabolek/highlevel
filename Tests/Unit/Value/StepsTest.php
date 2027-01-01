<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Precondition;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Transform\Base64Encode;
use Mabolek\Highlevel\Value\TransformedValue;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueTransformer;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class StepsTest extends UnitTestCase
{
    use ContextTestTrait;

    #[Test]
    public function stepsRunFromFirstToLast(): void
    {
        $steps = new Steps([new FieldValue(), $this->encode(new Previous()), $this->encode(new Previous())]);

        self::assertSame(
            base64_encode(base64_encode('field value')),
            $steps->resolve($this->createFieldContext())
        );
    }

    #[Test]
    public function firstStepReadsFieldValueAsPreviousResult(): void
    {
        self::assertSame('field value', (new Steps([new Previous()]))->resolve($this->createFieldContext()));
    }

    #[Test]
    public function firstStepInContentElementHasNoPreviousResult(): void
    {
        self::assertSame('', (new Steps([new Previous()]))->resolve($this->createElementContext()));
    }

    #[Test]
    public function nestedStepsContinueWithResultFromOutside(): void
    {
        $steps = new Steps([$this->encode('a'), new Steps([$this->encode(new Previous())])]);

        self::assertSame(base64_encode(base64_encode('a')), $steps->resolve($this->createFieldContext()));
    }

    #[Test]
    public function preconditionsAreCheckedBeforeFirstStep(): void
    {
        $first = $this->createMock(ValueProvider::class);
        $first->expects(self::never())->method('resolve');

        $last = new class () implements ValueTransformer, Precondition {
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

        (new Steps([$first, new Steps([new TransformedValue($last, new Previous(), ['mixed'])])]))
            ->resolve($this->createFieldContext());
    }

    #[Test]
    public function previousFileHasShortCacheKey(): void
    {
        $file = self::createStub(File::class);
        $file->method('getCombinedIdentifier')->willReturn('1:/a.png');
        $file->method('getSha1')->willReturn('abc');

        self::assertSame(
            '1:/a.png:abc',
            (new Previous())->getCacheKeyPart($this->createFieldContext()->withPrevious($file))
        );
    }

    private function encode(string|ValueProvider $value): TransformedValue
    {
        return new TransformedValue(new Base64Encode(), $value, ['string']);
    }
}
