<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\DependencyInjection\InvokableSignature;
use Mabolek\Highlevel\DependencyInjection\TransformerSignature;
use Mabolek\Highlevel\Integration\Field\FieldPass;
use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\ElementData;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FieldDescription;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FileName;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\NotInvokable;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\UpperCase;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\WrongParameter;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\WrongReturnType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class InvokableSignatureTest extends UnitTestCase
{
    #[Test]
    public function parameterTypesAreReturned(): void
    {
        self::assertSame(
            ['string'],
            InvokableSignature::parameters(UpperCase::class, FieldPass::getParameters(FieldButton::class), ['string'])
        );
        self::assertSame(
            [File::class],
            InvokableSignature::parameters(FileName::class, FieldPass::getParameters(FieldButton::class), ['string'])
        );
    }

    public static function invalidClassDataProvider(): array
    {
        return [
            'no __invoke()' => [NotInvokable::class, 1767267802],
            'wrong return type' => [WrongReturnType::class, 1767267803],
            'wrong parameter' => [WrongParameter::class, 1767267804],
            'class for content elements' => [ElementData::class, 1767267803],
        ];
    }

    #[Test]
    public function transformerSaysWhatItNeeds(): void
    {
        $signature = TransformerSignature::fromClass(FieldDescription::class);

        self::assertSame(
            [['string'], FieldContext::class, ['string']],
            [$signature->input, $signature->context, $signature->output]
        );
        self::assertSame([File::class], TransformerSignature::fromClass(FileName::class)->input);
        self::assertSame('', TransformerSignature::fromClass(FileName::class)->context);
    }

    #[Test]
    #[DataProvider('invalidTransformerDataProvider')]
    public function invalidTransformerThrowsException(string $class, int $expectedCode): void
    {
        $this->expectExceptionCode($expectedCode);

        TransformerSignature::fromClass($class);
    }

    public static function invalidTransformerDataProvider(): array
    {
        return [
            'no __invoke()' => [NotInvokable::class, 1767267802],
            'wrong return type' => [WrongReturnType::class, 1767267803],
            'wrong parameter' => [WrongParameter::class, 1767267804],
        ];
    }

    /**
     * @param class-string $class
     */
    #[Test]
    #[DataProvider('invalidClassDataProvider')]
    public function invalidClassThrowsException(string $class, int $expectedCode): void
    {
        $this->expectExceptionCode($expectedCode);

        InvokableSignature::parameters($class, FieldPass::getParameters(FieldButton::class), ['string']);
    }
}
