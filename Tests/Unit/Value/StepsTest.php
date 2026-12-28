<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Value\Base64Encode;
use Mabolek\Highlevel\Value\FieldValue;
use Mabolek\Highlevel\Value\Previous;
use Mabolek\Highlevel\Value\Steps;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class StepsTest extends UnitTestCase
{
    use ContextTestTrait;

    #[Test]
    public function stepsRunFromFirstToLast(): void
    {
        $steps = new Steps([new FieldValue(), new Base64Encode(new Previous()), new Base64Encode(new Previous())]);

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
        $steps = new Steps([new Base64Encode('a'), new Steps([new Base64Encode(new Previous())])]);

        self::assertSame(base64_encode(base64_encode('a')), $steps->resolve($this->createFieldContext()));
    }
}
