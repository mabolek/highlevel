<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Value\Condition\All;
use Mabolek\Highlevel\Value\Condition\Any;
use Mabolek\Highlevel\Value\Condition\Contains;
use Mabolek\Highlevel\Value\Condition\IsEmpty;
use Mabolek\Highlevel\Value\Condition\IsEqual;
use Mabolek\Highlevel\Value\Condition\IsGreater;
use Mabolek\Highlevel\Value\Condition\IsLess;
use Mabolek\Highlevel\Value\Condition\IsOneOf;
use Mabolek\Highlevel\Value\Condition\Matches;
use Mabolek\Highlevel\Value\Condition\Not;
use Mabolek\Highlevel\Value\Flow\IfElse;
use Mabolek\Highlevel\Value\Flow\StopQuietly;
use Mabolek\Highlevel\Value\Flow\StopQuietlyException;
use Mabolek\Highlevel\Value\Flow\StopWithError;
use Mabolek\Highlevel\Value\Flow\StopWithErrorException;
use Mabolek\Highlevel\Value\Flow\SwitchCase;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ConditionTest extends UnitTestCase
{
    use ContextTestTrait;

    public static function conditionDataProvider(): array
    {
        return [
            'empty text' => [new IsEmpty(), '', true],
            'spaces' => [new IsEmpty(), " \n", true],
            'nothing' => [new IsEmpty(), null, true],
            'empty list' => [new IsEmpty(), [], true],
            'zero is not empty' => [new IsEmpty(), '0', false],
            'list' => [new IsEmpty(), [''], false],
            'equal' => [new IsEqual('a'), 'a', true],
            'equal to a value' => [new IsEqual(new FieldValue()), 'field value', true],
            'equal to a number' => [new IsEqual(5), '5', true],
            'case matters' => [new IsEqual('A'), 'a', false],
            'numbers are compared as text' => [new IsEqual('1.0'), '1', false],
            'greater' => [new IsGreater(9), '10', true],
            'not greater if same' => [new IsGreater(9), '9', false],
            'less' => [new IsLess('0.5'), '0.25', true],
            'not less if same' => [new IsLess(9), '9', false],
            'one of' => [new IsOneOf(['a', new FieldValue()]), 'field value', true],
            'one of numbers' => [new IsOneOf([1, 2]), '2', true],
            'none of' => [new IsOneOf(['a', 'b']), 'ab', false],
            'text contains' => [new Contains('b'), 'abc', true],
            'text does not contain' => [new Contains('d'), 'abc', false],
            'list contains' => [new Contains('2'), [1, 2, [3]], true],
            'list contains only part' => [new Contains('b'), ['abc', ['b']], false],
            'matches' => [new Matches('/^\d+$/'), '123', true],
            'does not match' => [new Matches('/^\d+$/'), '12a', false],
            'not true' => [new Not(), true, false],
            'not zero' => [new Not(), '0', true],
        ];
    }

    #[Test]
    #[DataProvider('conditionDataProvider')]
    public function conditionIsChecked(ValueTransformer $condition, mixed $value, bool $expected): void
    {
        self::assertSame($expected, $condition($value, $this->createFieldContext()));
    }

    #[Test]
    public function fileIsNotEmpty(): void
    {
        self::assertFalse((new IsEmpty())(self::createStub(File::class)));
    }

    #[Test]
    public function textIsNotANumber(): void
    {
        $this->expectExceptionMessage('Expected a number, but got "many".');

        (new IsGreater(5))('many', $this->createFieldContext());
    }

    #[Test]
    public function wrongPatternIsExplained(): void
    {
        $this->expectExceptionMessage('The regular expression "[a" is wrong');

        (new Matches('[a'))('a');
    }

    public static function combinationDataProvider(): array
    {
        return [
            'all true' => [new All([true, 'a']), true],
            'one not true' => [new All(['a', '0']), false],
            'one true' => [new Any(['', 'a']), true],
            'none true' => [new Any(['', '0', []]), false],
        ];
    }

    #[Test]
    #[DataProvider('combinationDataProvider')]
    public function conditionsAreCombined(ValueProvider $value, bool $expected): void
    {
        self::assertSame($expected, $value->resolve($this->createFieldContext()));
    }

    #[Test]
    public function laterConditionsAreNotLoadedIfResultIsClear(): void
    {
        $context = $this->createFieldContext();

        self::assertFalse((new All([false, new StopQuietly()]))->resolve($context));
        self::assertTrue((new Any([true, new StopQuietly()]))->resolve($context));
    }

    public static function branchDataProvider(): array
    {
        $never = new StopQuietly();

        return [
            'then' => [new IfElse(true, 'a', $never, [['condition' => $never, 'then' => $never]]), 'a'],
            'first elseIf' => [
                new IfElse('', $never, $never, [
                    ['condition' => true, 'then' => 'b'],
                    ['condition' => $never, 'then' => $never],
                ]),
                'b',
            ],
            'else' => [
                new IfElse('0', $never, new FieldValue(), [['condition' => [], 'then' => $never]]),
                'field value',
            ],
            'list with values' => [new IfElse(true, ['a' => new FieldValue()], $never), ['a' => 'field value']],
            'case' => [new SwitchCase(new FieldValue(), ['field value' => 'a', 'b' => $never], $never), 'a'],
            'case with number' => [new SwitchCase('1', [0 => $never, 1 => 'a'], $never), 'a'],
            'empty case' => [new SwitchCase('', ['' => 'a'], $never), 'a'],
            'default' => [new SwitchCase('c', ['a' => $never], new FieldValue()), 'field value'],
            'case without result' => [new SwitchCase('a', ['a' => null], $never), null],
        ];
    }

    #[Test]
    #[DataProvider('branchDataProvider')]
    public function onlyOneBranchIsLoaded(ValueProvider $value, mixed $expected): void
    {
        self::assertSame($expected, $value->resolve($this->createFieldContext()));
    }

    #[Test]
    public function stopQuietlyStops(): void
    {
        $this->expectException(StopQuietlyException::class);

        (new StopQuietly())->resolve($this->createFieldContext());
    }

    #[Test]
    public function stopWithErrorHasMessage(): void
    {
        $this->expectException(StopWithErrorException::class);
        $this->expectExceptionMessage('field value');

        (new StopWithError(self::createStub(LanguageServiceFactory::class), new FieldValue()))
            ->resolve($this->createFieldContext());
    }
}
