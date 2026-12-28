<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\DependencyInjection\ContentElementPass;
use Mabolek\Highlevel\DependencyInjection\FieldButtonPass;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\UpperCase;
use Mabolek\Highlevel\Value\FieldValue;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\Previous;
use Mabolek\Highlevel\Value\RestRequest;
use Mabolek\Highlevel\Value\StdWrap;
use Mabolek\Highlevel\Value\ValueAction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class YamlPassTest extends YamlPassTestCase
{
    #[Test]
    public function fieldButtonIsCreated(): void
    {
        $definition = $this->processAction('!FieldValue')->getDefinition('highlevel.my_extension.test');

        self::assertSame(ValueAction::class, $definition->getClass());
        self::assertSame(FieldValue::class, $definition->getArgument('$value')->getClass());
        self::assertSame(
            [['fields' => ['tt_content.header'], 'setting' => [], 'label' => 'Test', 'icon' => 'actions-bolt']],
            $definition->getTag(FieldButtonPass::TAG)
        );
    }

    #[Test]
    public function fieldsCanComeFromSetting(): void
    {
        $definition = $this->process(<<<'YAML'
            fieldButtons:
              test:
                field: !Setting { extension: my_extension, name: fields }
                label: 'Test'
                action: !FieldValue
            YAML)->getDefinition('highlevel.my_extension.test');

        self::assertSame(['my_extension', 'fields'], $definition->getTag(FieldButtonPass::TAG)[0]['setting']);
    }

    #[Test]
    public function actionCanBeClassName(): void
    {
        $container = $this->processAction(UpperCase::class);

        self::assertSame(UpperCase::class, $container->getDefinition('highlevel.my_extension.test')->getClass());
    }

    #[Test]
    public function argumentsBecomeConstructorArguments(): void
    {
        $value = $this->getActionValue("!RestRequest { url: 'https://example.com', query: { q: !FieldValue } }");

        self::assertSame(RestRequest::class, $value->getClass());
        self::assertSame('https://example.com', $value->getArgument('$url'));
        self::assertSame(FieldValue::class, $value->getArgument('$query')['q']->getClass());
    }

    #[Test]
    public function invokableClassGetsValueAndConstructorArguments(): void
    {
        $value = $this->getActionValue("!UpperCase { value: !FieldValue, suffix: '!' }");

        self::assertSame(InvokableValue::class, $value->getClass());
        self::assertSame(FieldValue::class, $value->getArgument('$value')->getClass());
        self::assertSame(UpperCase::class, $value->getArgument('$object')->getClass());
        self::assertSame('!', $value->getArgument('$object')->getArgument('$suffix'));
    }

    #[Test]
    public function stepsUsePreviousResultAsDefaultValue(): void
    {
        $steps = $this->getActionValue('!Steps [ !FieldValue, !Base64Encode, !UpperCase ]')->getArgument('$steps');

        self::assertSame(Previous::class, $steps[1]->getArgument('$value')->getClass());
        self::assertSame(Previous::class, $steps[2]->getArgument('$value')->getClass());
    }

    #[Test]
    public function stdWrapFunctionsAreSeparatedFromValue(): void
    {
        $value = $this->getActionValue('!StdWrap { value: !FieldValue, trim: true, case: upper }');

        self::assertSame(StdWrap::class, $value->getClass());
        self::assertSame(['trim' => true, 'case' => 'upper'], $value->getArgument('$functions'));
    }

    #[Test]
    public function contentElementIsCreated(): void
    {
        $container = $this->process(<<<'YAML'
            contentElements:
              events:
                label: 'Events'
                fields:
                  limit: { label: 'Limit', type: number }
                data: !RestRequest { url: 'https://example.com', query: { offset: !PageOffset } }
                pagination: { itemsPerPage: !Input { name: limit }, items: data, total: total }
                detail:
                  title: name
                  data: !RestRequest { url: 'https://example.com/{id}', urlVariables: { id: !ItemId } }
            YAML);
        $tag = $container->getDefinition('highlevel.my_extension.element.events')->getTag(ContentElementPass::TAG)[0];

        self::assertSame('my_extension', $tag['extension']);
        self::assertSame('Events', $tag['configuration']['template']);
        self::assertSame('limit', $tag['configuration']['pagination']['itemsPerPageField']);
        self::assertSame('highlevel.my_extension.element.events.detail', $tag['configuration']['detail']['data']);
        self::assertTrue($container->hasDefinition('highlevel.my_extension.element.events.detail'));
    }

    #[Test]
    public function paginationWithCustomObjectNeedsNoPageObject(): void
    {
        $container = $this->process(<<<'YAML'
            contentElements:
              all:
                label: 'All'
                data: !CustomValue
                pagination: { itemsPerPage: 5 }
              split:
                label: 'Split'
                data: !CustomValue
                pagination: { itemsPerPage: 5, items: items, total: total }
            YAML);

        self::assertTrue($container->hasDefinition('highlevel.my_extension.element.all'));
        self::assertTrue($container->hasDefinition('highlevel.my_extension.element.split'));
    }

    public static function invalidActionDataProvider(): array
    {
        $request = "!RestRequest { url: 'https://example.com', %s }";

        return [
            'missing action' => ['~', '"action" must be'],
            'unknown object' => ['!Unknown', 'Unknown object "!Unknown". Available: !Base64Encode'],
            'missing value' => ['!UpperCase', '"!UpperCase" needs a "value"'],
            'list instead of arguments' => ['!Base64Encode [ !FieldValue ]', 'needs named arguments'],
            'value for class without text parameter' => ['!FileName { value: a }', 'does not take a "value"'],
            'object for content elements' => ['!Input { name: city }', 'cannot be used here'],
            'item ID in button' => ['!ItemId', 'cannot be used here'],
            'page number in button' => ['!PageNumber', 'cannot be used here'],
            'class for content elements' => ['!ElementData', 'cannot be used here'],
            'previous outside of steps' => ['!Base64Encode { value: !Previous }', 'only be used inside "!Steps"'],
            'empty steps' => ['!Steps []', 'needs a list'],
            'step is not an object' => ['!Steps [ !FieldValue, a ]', 'Step 2 is not an object'],
            'step ignores result' => [
                '!Steps [ !FieldValue, !FileContent ]',
                'Step 2 (!FileContent) does not use the result of step 1',
            ],
            'unknown stdWrap function' => [
                '!StdWrap { value: !FieldValue, insertData: true }',
                'does not support "insertData"',
            ],
            'stdWrap order' => ['!StdWrap { value: !FieldValue, case: upper, trim: true }', 'in the order trim, case'],
            'json without method' => [sprintf($request, 'json: { a: 1 }'), 'also needs a "method"'],
            'cache of request is not a list' => [sprintf($request, 'cache: 900'), '"cache" needs a "lifetime"'],
            'cache of request without lifetime' => [sprintf($request, 'cache: { stale: 5 }'), 'needs a "lifetime"'],
            'unknown cache option' => [
                sprintf($request, 'cache: { lifetime: 5, stael: 5 }'),
                'Unknown cache option "stael"',
            ],
            'cache without value' => ['!Cache { lifetime: 5 }', '"!Cache" needs a "value"'],
            'cache without lifetime' => ['!Cache { value: !FieldValue }', 'needs a "lifetime"'],
            'cache of plain text' => ['!Cache { value: a, lifetime: 5 }', 'must be an object'],
            'cache as first step' => ['!Steps [ !Cache { lifetime: 5 }, !Base64Encode ]', 'no steps before it'],
        ];
    }

    #[Test]
    #[DataProvider('invalidActionDataProvider')]
    public function invalidActionThrowsExceptionWithExplanation(string $action, string $expectedMessage): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->processAction($action);
    }

    public static function invalidDataDataProvider(): array
    {
        $request = "!RestRequest { url: 'https://example.com', query: { a: %s } }";

        return [
            'missing data' => ['~', '"data" must be'],
            'unknown input field' => [sprintf($request, '!Input { name: town }'), 'Available: city, limit'],
            'input without name' => [sprintf($request, '!Input'), 'needs the "name" of a field'],
            'item ID in list' => [sprintf($request, '!ItemId'), 'cannot be used here'],
            'field value' => [sprintf($request, '!FieldValue'), 'cannot be used here'],
            'class for buttons' => [sprintf($request, '!FieldInformation'), 'cannot be used here'],
            'page offset without pagination' => [sprintf($request, '!PageOffset'), 'cannot be used here'],
        ];
    }

    #[Test]
    #[DataProvider('invalidDataDataProvider')]
    public function invalidDataThrowsExceptionWithExplanation(string $data, string $expectedMessage): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->processData($data);
    }

    public static function invalidPaginationDataProvider(): array
    {
        $all = "!RestRequest { url: 'https://example.com' }";
        $split = "!RestRequest { url: 'https://example.com', query: { offset: !PageOffset } }";

        return [
            'number only' => [$all, '10', '"pagination" needs options'],
            'wrong object' => [$all, '{ itemsPerPage: !FieldValue }', 'must be a number or "!Input"'],
            'offset without total' => [$split, '{ itemsPerPage: 5 }', 'needs "total" and "items"'],
            'total without offset' => [$all, '{ items: a, total: b }', '"total" is for services that split the list'],
        ];
    }

    #[Test]
    #[DataProvider('invalidPaginationDataProvider')]
    public function invalidPaginationThrowsExceptionWithExplanation(
        string $data,
        string $pagination,
        string $expectedMessage
    ): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->processData($data . "\n    pagination: " . $pagination);
    }

    #[Test]
    public function misspelledKeyIsExplained(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Invalid field button "test"');

        $this->process("fieldButtons:\n  test:\n    feild: pages.title\n    label: 'Test'\n    action: !FieldValue");
    }

    #[Test]
    public function emptyFileIsAccepted(): void
    {
        self::assertSame([], $this->process('')->findTaggedServiceIds(FieldButtonPass::TAG));
    }

    #[Test]
    public function stepsWithoutCacheAreNotWrapped(): void
    {
        $steps = $this->getActionValue('!Steps [ !FieldValue, !Base64Encode, !Base64Encode ]');

        self::assertCount(3, $steps->getArgument('$steps'));
    }

    private function getActionValue(string $action): Definition
    {
        return $this->getValue($this->processAction($action));
    }

    private function getValue(ContainerBuilder $container): Definition
    {
        return $container->getDefinition('highlevel.my_extension.test')->getArgument('$value');
    }
}
