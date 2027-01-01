<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Mabolek\Highlevel\Integration\ContentElement\ContentElementPass;
use Mabolek\Highlevel\Integration\Field\InvokableFieldValue;
use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonRegistry;
use Mabolek\Highlevel\Integration\FieldInformation\FieldInformation;
use Mabolek\Highlevel\Integration\FieldInformation\FieldInformationRegistry;
use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\NotInvokable;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\UpperCase;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\File;
use Mabolek\Highlevel\Value\Source\Request\JsonRequest;
use Mabolek\Highlevel\Value\Structure;
use Mabolek\Highlevel\Value\Transform\Option\LetterCase;
use Mabolek\Highlevel\Value\TransformedValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class YamlPassTest extends YamlPassTestCase
{
    #[Test]
    public function fieldButtonIsCreated(): void
    {
        $definition = $this->processFieldButton('!FieldValue')->getDefinition('highlevel.my_extension.test');

        self::assertSame(InvokableFieldValue::class, $definition->getClass());
        self::assertSame(FieldValue::class, $definition->getArgument('$value')->getClass());
        self::assertSame(
            [[
                'kind' => FieldButton::class,
                'targets' => ['tt_content.header'],
                'setting' => [],
                'label' => 'Test',
                'fileExtensions' => [],
                'icon' => 'actions-bolt',
                'confirm' => true,
                'fields' => [],
            ]],
            $definition->getTag(FieldButtonRegistry::class)
        );
    }

    #[Test]
    public function fieldInformationIsCreated(): void
    {
        $definition = $this->process(<<<'YAML'
            integrations:
              test: !FieldInformation
                field: [pages.title, pages.subtitle]
                label: 'Test'
                fileExtensions: [JPG]
                value: !FieldValue
            YAML)->getDefinition('highlevel.my_extension.test');

        self::assertSame(InvokableFieldValue::class, $definition->getClass());
        self::assertSame(
            [[
                'kind' => FieldInformation::class,
                'targets' => ['pages.title', 'pages.subtitle'],
                'setting' => [],
                'label' => 'Test',
                'fileExtensions' => ['jpg'],
            ]],
            $definition->getTag(FieldInformationRegistry::class)
        );
        self::assertSame([], $definition->getTag(FieldButtonRegistry::class));
    }

    #[Test]
    public function fieldsCanComeFromSetting(): void
    {
        $definition = $this->process(<<<'YAML'
            integrations:
              test: !FieldButton
                field: !Setting { extension: my_extension, name: fields }
                label: 'Test'
                value: !FieldValue
            YAML)->getDefinition('highlevel.my_extension.test');

        self::assertSame(['my_extension', 'fields'], $definition->getTag(FieldButtonRegistry::class)[0]['setting']);
    }

    #[Test]
    public function valueCanBeClassName(): void
    {
        $container = $this->processFieldButton(UpperCase::class);

        self::assertSame(UpperCase::class, $container->getDefinition('highlevel.my_extension.test')->getClass());
    }

    #[Test]
    public function argumentsBecomeConstructorArguments(): void
    {
        $value = $this->getButtonValue("!JsonRequest { url: 'https://example.com', query: { q: !FieldValue } }");

        self::assertSame(JsonRequest::class, $value->getClass());
        self::assertSame('https://example.com', $value->getArgument('$url'));
        self::assertSame(FieldValue::class, $value->getArgument('$query')['q']->getClass());
    }

    #[Test]
    public function transformerGetsValueAndConstructorArguments(): void
    {
        $value = $this->getButtonValue("!UpperCase { value: !FieldValue, suffix: '!' }");

        self::assertSame(TransformedValue::class, $value->getClass());
        self::assertSame(FieldValue::class, $value->getArgument('$value')->getClass());
        self::assertSame(UpperCase::class, $value->getArgument('$transformer')->getClass());
        self::assertSame('!', $value->getArgument('$transformer')->getArgument('$suffix'));
    }

    #[Test]
    public function stepsUsePreviousResultAsDefaultValue(): void
    {
        $steps = $this->getButtonValue('!Steps [ !FieldValue, !Base64Encode, !UpperCase ]')->getArgument('$steps');

        self::assertSame(Previous::class, $steps[1]->getArgument('$value')->getClass());
        self::assertSame(Previous::class, $steps[2]->getArgument('$value')->getClass());
    }

    public static function startDataProvider(): array
    {
        return [
            'file' => ['!FileContent', File::class],
            'file or text' => ['!ResizeImage { maxWidth: 1, maxHeight: 1 }', File::class],
            'text in steps' => ['!Steps [ !Trim ]', Previous::class],
            'file in steps' => ['!Steps [ !FileContent, !Base64Encode ]', File::class],
            'file or text in later step' => [
                '!Steps [ !FieldValue, !ResizeImage { maxWidth: 1, maxHeight: 1 } ]',
                Previous::class,
                1,
            ],
            'file or text in nested steps' => [
                '!Steps [ !FieldValue, !Steps [ !ResizeImage { maxWidth: 1, maxHeight: 1 } ] ]',
                Previous::class,
                1,
            ],
        ];
    }

    #[Test]
    #[DataProvider('startDataProvider')]
    public function transformerWithoutValueHasUsefulStart(string $yaml, string $expected, int $step = 0): void
    {
        $value = $this->getButtonValue($yaml);

        while ($value->getClass() === Steps::class) {
            $value = $value->getArgument('$steps')[$step] ?? $value->getArgument('$steps')[0];
        }

        self::assertSame($expected, $value->getArgument('$value')->getClass());
    }

    #[Test]
    public function everythingBelowTagCanBeValue(): void
    {
        $value = $this->getButtonValue('!JsonEncode { value: 5, text: !FieldValue }')->getArgument('$value');

        self::assertSame(5, $value['value']);
        self::assertSame(FieldValue::class, $value['text']->getClass());
        self::assertSame(['a'], $this->getButtonValue('!JsonEncode [ a ]')->getArgument('$value'));
        self::assertSame(
            Previous::class,
            $this->getButtonValue('!Steps [ !FieldValue, !JsonEncode ]')
                ->getArgument('$steps')[1]->getArgument('$value')->getClass()
        );
    }

    #[Test]
    public function optionBecomesEnum(): void
    {
        $value = $this->getButtonValue('!ChangeCase { value: !FieldValue, to: upper }');

        self::assertSame(LetterCase::Upper, $value->getArgument('$transformer')->getArgument('$to'));
    }

    #[Test]
    public function missingOptionIsNotLeftToAutowiring(): void
    {
        $value = $this->getButtonValue('!ResizeImage { value: !FieldValue, maxWidth: 1, maxHeight: 1 }')
            ->getArgument('$transformer');

        self::assertArrayHasKey('$format', $value->getArguments());
        self::assertNull($value->getArgument('$format'));
    }

    #[Test]
    public function contentElementIsCreated(): void
    {
        $container = $this->process(<<<'YAML'
            integrations:
              events: !ListContentElement
                label: 'Events'
                fields:
                  limit: { label: 'Limit', type: number }
                value: !JsonRequest { url: 'https://example.com', query: { offset: !PageOffset } }
                pagination: { itemsPerPage: !Input { name: limit }, items: data, total: total }
                singleView:
                  title: name
                  value: !JsonRequest { url: 'https://example.com/{id}', urlVariables: { id: !ItemId } }
            YAML);
        $id = 'highlevel.my_extension.contentElement.events';
        $tag = $container->getDefinition($id)->getTag(ContentElementPass::TAG)[0];

        self::assertSame('my_extension', $tag['extension']);
        self::assertSame('Events', $tag['configuration']['template']);
        self::assertSame('limit', $tag['configuration']['pagination']['itemsPerPageField']);
        self::assertSame($id . '.singleView', $tag['configuration']['singleView']['value']);
        self::assertTrue($container->hasDefinition($id . '.singleView'));
    }

    #[Test]
    public function paginationWithCustomObjectNeedsNoPageObject(): void
    {
        $container = $this->process(<<<'YAML'
            integrations:
              all: !ListContentElement
                label: 'All'
                value: !CustomValue
                pagination: { itemsPerPage: 5 }
              split: !ListContentElement
                label: 'Split'
                value: !CustomValue
                pagination: { itemsPerPage: 5, items: items, total: total }
            YAML);

        self::assertTrue($container->hasDefinition('highlevel.my_extension.contentElement.all'));
        self::assertTrue($container->hasDefinition('highlevel.my_extension.contentElement.split'));
    }

    public static function invalidButtonValueDataProvider(): array
    {
        $request = "!JsonRequest { url: 'https://example.com', %s }";

        return [
            'missing value for button' => ['~', '"value" must be'],
            'unknown value' => ['!Unknown', 'Unknown value "!Unknown". Available: !All'],
            'missing value' => ['!UpperCase', '"!UpperCase" needs a "value"'],
            'list instead of arguments' => ['!Base64Encode [ !FieldValue ]', 'needs named arguments'],
            'text instead of file' => ['!FileName { value: a }', '"!FileName" needs a file, but gets text.'],
            'text instead of list' => [
                '!Steps [ !Trim, !Extract { path: a } ]',
                'needs a list or an object, but gets text.',
            ],
            'file instead of text' => ['!Trim { value: !File }', '"!Trim" needs text, but gets a file.'],
            'file instead of text in steps' => ['!Steps [ !File, !Trim ]', '"!Trim" needs text, but gets a file.'],
            'text in first step' => ['!Steps [ !Extract { path: a } ]', 'needs a list or an object, but gets text.'],
            'argument that does not exist' => [
                '!Crop { value: !FieldValue, maxCharacters: 5, max: 5 }',
                '"!Crop" has no "max". Available: maxCharacters, append, respectWordBoundaries.',
            ],
            'argument for class without arguments' => ['!FieldValue { a: 1 }', 'has no "a". Available: nothing.'],
            'cache of a file' => ['!Cache { lifetime: 5, value: !File }', 'cannot remember a file'],
            'cache of a file after a check' => [
                '!Cache { lifetime: 5, value: !Steps [ !File, !If { condition: a, then: !StopQuietly } ] }',
                'cannot remember a file',
            ],
            'value for content elements' => ['!Input { name: city }', 'cannot be used here'],
            'item ID in button' => ['!ItemId', 'cannot be used here'],
            'page number in button' => ['!PageNumber', 'cannot be used here'],
            'class for content elements' => ['!ElementData { value: a }', 'cannot be used here'],
            'previous outside of steps' => ['!Base64Encode { value: !Previous }', 'only be used inside "!Steps"'],
            'empty steps' => ['!Steps []', 'needs a list'],
            'step is plain text' => ['!Steps [ !FieldValue, a ]', 'Step 2 is not a tag'],
            'step ignores result' => [
                '!Steps [ !FieldValue, !RecordField { name: a } ]',
                'Step 2 (!RecordField) does not use the result of step 1',
            ],
            'missing argument' => ['!Crop { value: !FieldValue }', '"!Crop" needs "maxCharacters".'],
            'missing option' => ['!ChangeCase { value: !FieldValue }', '"!ChangeCase" needs "to".'],
            'missing address' => ['!JsonRequest { method: GET }', '"!JsonRequest" needs "url".'],
            'unknown option' => [
                '!ChangeCase { value: !FieldValue, to: big }',
                '"to" of "!ChangeCase" must be one of: upper, lower, capitalize,',
            ],
            'value instead of option' => [
                '!ChangeCase { value: !FieldValue, to: !FieldValue }',
                'must be one of: upper',
            ],
            'data without method' => [sprintf($request, 'data: { a: 1 }'), 'also needs a "method"'],
            'old name of data' => [sprintf($request, 'method: POST, json: { a: 1 }'), '"!JsonRequest" has no "json".'],
            'cache of request is not a list' => [sprintf($request, 'cache: 900'), '"cache" needs a "lifetime"'],
            'cache of request without lifetime' => [sprintf($request, 'cache: { stale: 5 }'), 'needs a "lifetime"'],
            'unknown cache option' => [
                sprintf($request, 'cache: { lifetime: 5, stael: 5 }'),
                'Unknown cache option "stael"',
            ],
            'label for something that is not a text' => [
                "!JsonRequest { url: a, responsePath: 'LLL:b' }",
                '"responsePath" of "!JsonRequest" cannot be a label.',
            ],
            'tagged label for something that is not a text' => [
                "!JsonRequest { url: a, responsePath: !Translatable 'LLL:b' }",
                '"responsePath" of "!JsonRequest" cannot be a label.',
            ],
            'translatable without label' => ['!Wrap { value: !Translatable Hello }', '"!Translatable" needs a text'],
            'translatable without anything' => [
                '!Steps [ !FieldValue, !Translatable ]',
                '"!Translatable" needs a text',
            ],
            'translatable structure without label' => [
                '!JsonRequest { url: a, method: POST, data: !Translatable { b: c } }',
                '"!Translatable" needs a text',
            ],
            'if without else' => [
                '!If { condition: !FieldValue, then: a }',
                '"!If" needs "else", because it is not in "!Steps". To do nothing, use "else: !StopQuietly".',
            ],
            'if without then' => ['!If { condition: !FieldValue, else: a }', '"!If" needs "then".'],
            'misspelled elseIf' => [
                '!If { condition: a, then: a, elseif: [], else: a }',
                '"!If" has no "elseif". Available: condition, then, else, elseIf.',
            ],
            'elseIf without list' => [
                '!If { condition: a, then: a, elseIf: { condition: a, then: a }, else: a }',
                '"elseIf" of "!If" needs a list.',
            ],
            'elseIf without then' => [
                '!If { condition: a, then: a, elseIf: [ { condition: a, than: a } ], else: a }',
                '"elseIf" of "!If" needs a list.',
            ],
            'switch without cases' => ['!Switch { value: !FieldValue, default: a }', '"!Switch" needs "cases"'],
            'switch without default' => [
                '!Switch { value: !FieldValue, cases: { a: a } }',
                '"!Switch" needs "default"',
            ],
            'switch without value' => ['!Switch { cases: { a: a }, default: a }', '"!Switch" needs "value".'],
            'switch with a file' => [
                '!Switch { value: !File, cases: { a: a }, default: a }',
                '"!Switch" needs text, but gets a file.',
            ],
            'one condition instead of a list' => ['!All { value: !FieldValue }', '"!All" needs a list of conditions.'],
            'no conditions' => ['!Any []', '"!Any" needs a list of conditions.'],
            'steps after a stop' => [
                '!Steps [ !StopQuietly, !Trim ]',
                'Step 1 (!StopQuietly) always stops, so the steps after it are never used.',
            ],
            'branches without text' => [
                '!Steps [ !If { condition: a, then: !File, else: !StopQuietly }, !Trim ]',
                '"!Trim" needs text, but gets a file.',
            ],
            'branches ignore result' => [
                '!Steps [ !FieldValue, !If { condition: a, then: b, else: c } ]',
                'Step 2 (!If) does not use the result of step 1',
            ],
            'check between steps is not their result' => [
                '!Steps [ !FieldValue, !If { condition: a, then: !StopQuietly }, !RecordField { name: a } ]',
                'Step 3 (!RecordField) does not use the result of step 1',
            ],
            'cache without value' => ['!Cache { lifetime: 5 }', '"!Cache" needs a "value"'],
            'cache without lifetime' => ['!Cache { value: !FieldValue }', 'needs a "lifetime"'],
            'cache of plain text' => ['!Cache { value: a, lifetime: 5 }', 'must be a tag'],
            'cache as first step' => ['!Steps [ !Cache { lifetime: 5 }, !Base64Encode ]', 'no steps before it'],
        ];
    }

    #[Test]
    #[DataProvider('invalidButtonValueDataProvider')]
    public function invalidButtonValueThrowsExceptionWithExplanation(
        string $value,
        string $expectedMessage
    ): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->processFieldButton($value);
    }

    /**
     * After a check, steps go on as if it was not there.
     */
    #[Test]
    #[DataProvider('checkDataProvider')]
    public function checkDoesNotCountAsStep(string $check): void
    {
        $steps = $this->getButtonValue('!Steps [ ' . $check . ', !FileContent, ' . $check . ', !Base64Encode ]')
            ->getArgument('$steps');

        self::assertSame(File::class, $steps[1]->getArgument('$value')->getClass());
        self::assertSame(Previous::class, $steps[3]->getArgument('$value')->getClass());
    }

    /**
     * Everywhere else, a text could be data that only looks like a label.
     */
    #[Test]
    public function onlyTextArgumentsAreLabelsWithoutTag(): void
    {
        $data = $this->getButtonValue(
            "!JsonRequest { url: a, method: POST, data: { b: 'LLL:c', d: !Wrap { value: 'LLL:e', after: 'LLL:f' } } }"
        )->getArgument('$data');

        self::assertSame('LLL:c', $data['b']);
        self::assertSame('LLL:e', $data['d']->getArgument('$value'));
        $this->assertLabel('LLL:f', $data['d']->getArgument('$transformer')->getArgument('$after'));
    }

    #[Test]
    public function dataCanBeTranslatable(): void
    {
        $data = $this->getButtonValue(
            "!JsonRequest { url: a, method: POST, data: { b: !Translatable 'LLL:c', d: 'LLL:e' } }"
        )->getArgument('$data');

        $this->assertLabel('LLL:c', $data['b']);
        self::assertSame('LLL:e', $data['d']);
    }

    #[Test]
    public function structureCanBeTranslatable(): void
    {
        $data = $this->getButtonValue(
            "!JsonRequest { url: a, method: POST, data: !Translatable { b: ['LLL:c', d], e: !Wrap { value: 'LLL:f' }, "
                . "g: !Translatable 'LLL:h' } }"
        )->getArgument('$data');

        $this->assertLabel('LLL:c', $data['b'][0]);
        self::assertSame('d', $data['b'][1]);
        $this->assertLabel('LLL:f', $data['e']->getArgument('$value'));
        $this->assertLabel('LLL:h', $data['g']);
    }

    #[Test]
    #[DataProvider('translatableStructureDataProvider')]
    public function translatableStructureCanBeWholeValue(string $yaml, string $argument): void
    {
        $value = $this->getButtonValue($yaml);
        $structure = $argument === '' ? $value : $value->getArgument($argument);
        $structure = is_array($structure) ? $structure[0] : $structure;

        self::assertSame(Structure::class, $structure->getClass());
        $this->assertLabel('LLL:b', $structure->getArgument('$content')['a']);
    }

    public static function translatableStructureDataProvider(): array
    {
        return [
            'value' => ["!Translatable { a: 'LLL:b' }", ''],
            'step' => ["!Steps [ !Translatable { a: 'LLL:b' }, !IsEmpty ]", '$steps'],
            'cache' => ["!Cache { lifetime: 5, value: !Translatable { a: 'LLL:b' } }", '$value'],
        ];
    }

    private function assertLabel(string $expected, mixed $actual): void
    {
        self::assertInstanceOf(Definition::class, $actual);
        self::assertSame(Label::class, $actual->getClass());
        self::assertSame($expected, $actual->getArgument('$label'));
    }

    public static function checkDataProvider(): array
    {
        return [
            'if' => ['!If { condition: !FieldValue, then: !StopQuietly }'],
            'else' => ["!If { condition: !FieldValue, then: !Previous, else: !StopWithError { message: 'No' } }"],
            'else if' => [
                '!If { condition: a, then: !StopQuietly, elseIf: [ { condition: b, then: !StopQuietly } ] }',
            ],
            'nested' => ['!If { condition: a, then: !If { condition: b, then: !StopQuietly } }'],
            'switch' => ['!Switch { value: !FieldValue, cases: { a: !StopQuietly } }'],
            'steps that end with a stop' => ['!If { condition: a, then: !Steps [ !Trim, !StopQuietly ] }'],
        ];
    }

    #[Test]
    public function branchesAndConditionsUsePreviousResult(): void
    {
        $steps = $this->getButtonValue(
            '!Steps [ !FieldValue, !If { condition: !Not { value: !IsEmpty }, then: !Trim }, '
                . '!Switch { cases: { a: b } } ]'
        )->getArgument('$steps');

        $condition = $steps[1]->getArgument('$condition')->getArgument('$value');

        self::assertSame(Previous::class, $condition->getArgument('$value')->getClass());
        self::assertSame(Previous::class, $steps[1]->getArgument('$then')->getArgument('$value')->getClass());
        self::assertSame(Previous::class, $steps[1]->getArgument('$else')->getClass());
        self::assertSame(Previous::class, $steps[2]->getArgument('$value')->getClass());
        self::assertSame(Previous::class, $steps[2]->getArgument('$default')->getClass());
    }

    public static function invalidContentElementValueDataProvider(): array
    {
        $request = "!JsonRequest { url: 'https://example.com', query: { a: %s } }";

        return [
            'missing value' => ['~', '"value" must be'],
            'unknown input field' => [sprintf($request, '!Input { name: town }'), 'Available: city, limit'],
            'input without name' => [sprintf($request, '!Input'), 'needs the "name" of a field'],
            'item ID in list' => [sprintf($request, '!ItemId'), 'cannot be used here'],
            'field value' => [sprintf($request, '!FieldValue'), 'cannot be used here'],
            'class for buttons' => [sprintf($request, '!FieldDescription { value: a }'), 'cannot be used here'],
            'file' => [sprintf($request, '!FileContent'), '"!FileContent" cannot be used here'],
            'page offset without pagination' => [sprintf($request, '!PageOffset'), 'cannot be used here'],
        ];
    }

    #[Test]
    #[DataProvider('invalidContentElementValueDataProvider')]
    public function invalidContentElementValueThrowsExceptionWithExplanation(
        string $value,
        string $expectedMessage
    ): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->processContentElement($value);
    }

    public static function invalidPaginationDataProvider(): array
    {
        $all = "!JsonRequest { url: 'https://example.com' }";
        $split = "!JsonRequest { url: 'https://example.com', query: { offset: !PageOffset } }";

        return [
            'number only' => [$all, '10', '"pagination" needs options'],
            'wrong value' => [$all, '{ itemsPerPage: !FieldValue }', 'must be a number or "!Input"'],
            'offset without total' => [$split, '{ itemsPerPage: 5 }', 'needs "total" and "items"'],
            'total without offset' => [$all, '{ items: a, total: b }', '"total" is for services that split the list'],
        ];
    }

    #[Test]
    #[DataProvider('invalidPaginationDataProvider')]
    public function invalidPaginationThrowsExceptionWithExplanation(
        string $value,
        string $pagination,
        string $expectedMessage
    ): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->processContentElement($value . "\n    pagination: " . $pagination);
    }

    #[Test]
    public function misspelledKeyIsExplained(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Invalid integration "test"');

        $this->process("integrations:\n  test: !FieldButton { feild: pages.title, label: 'Test', value: !FieldValue }");
    }

    public static function invalidIntegrationDataProvider(): array
    {
        $available = 'Available: !FieldButton, !FieldInformation, !MediaButton, !FolderButton, '
            . '!RecordButton, !DashboardWidget, !ItemContentElement, !ListContentElement.';

        return [
            'unknown top-level key' => [
                "fieldButtons:\n  test:\n    label: 'Test'",
                'Available: values, integrations.',
            ],
            'no tag' => ["integrations:\n  test:\n    label: 'Test'", 'It must be a tag. ' . $available],
            'unknown tag' => [
                "integrations:\n  test: !Button { label: 'Test' }",
                '"!Button" is not an integration. ' . $available,
            ],
            'value instead of integration' => [
                'integrations: { test: !FieldValue }',
                '"!FieldValue" is not an integration. ' . $available,
            ],
            'integration instead of value' => [
                "values:\n  Test: !FieldButton { label: 'Test' }",
                'Unknown value "!FieldButton".',
            ],
            'media button with table in field' => [
                "integrations:\n  test: !MediaButton\n    label: T\n"
                    . "    field: sys_file_metadata.title\n    value: !FieldValue",
                '"field" must be the name of one field without the table, but it is "sys_file_metadata.title".',
            ],
            'record button without table' => [
                "integrations:\n  test: !RecordButton { label: T, value: !FieldValue }",
                '($table) not passed',
            ],
            'record button for files' => [
                "integrations:\n  test: !RecordButton { table: pages, label: T, fileExtensions: [], value: x }",
                'Unknown named parameter $fileExtensions',
            ],
            'recursive button for other tables' => [
                "integrations:\n  test: !RecordButton\n    table: tt_content\n    label: T\n"
                    . "    recursive: true\n    value: x",
                '"recursive" only works with the table "pages".',
            ],
            'widget with field value' => [
                "integrations:\n  test: !DashboardWidget { label: T, value: !FieldValue }",
                '"!FieldValue" cannot be used here',
            ],
            'widget with unknown input' => [
                "integrations:\n  test: !DashboardWidget { label: T, value: !Input { name: city } }",
                '"!Input" cannot be used here without "fields".',
            ],
            'widget with wrong size' => [
                "integrations:\n  test: !DashboardWidget { label: T, width: huge, value: !Language }",
                '"height" and "width" must be one of: small, medium, large.',
            ],
            'widget with wrong field type' => [
                "integrations:\n  test: !DashboardWidget\n    label: T\n"
                    . "    fields: { a: { label: A, type: link } }\n    value: !Language",
                'The "type" of field "a" must be one of: check, input, number, select.',
            ],
            'widget with unknown field option' => [
                "integrations:\n  test: !DashboardWidget\n    label: T\n"
                    . "    fields: { a: { label: A, type: input, required: true } }\n    value: !Language",
                'Field "a" cannot have "required" here.',
            ],
            'widget with incomplete field' => [
                "integrations:\n  test: !DashboardWidget\n    label: T\n"
                    . "    fields: { a: { type: input } }\n    value: !Language",
                'Field "a" needs a "label" and a "type".',
            ],
            'widget with empty select' => [
                "integrations:\n  test: !DashboardWidget\n    label: T\n"
                    . "    fields: { a: { label: A, type: select } }\n    value: !Language",
                'Field "a" needs "items" with a "label" and a "value".',
            ],
            'widget with link but without title' => [
                "integrations:\n  test: !DashboardWidget { label: T, itemLink: url, value: !Language }",
                '"itemLink" needs "itemTitle"',
            ],
            'widget with title and template' => [
                "integrations:\n  test: !DashboardWidget\n    label: T\n"
                    . "    itemTitle: name\n    template: Own\n    value: !Language",
                'neither of them can be combined with "template"',
            ],
            'button with unknown input field' => [
                <<<'YAML'
                    integrations:
                      test: !RecordButton
                        table: pages
                        label: T
                        fields: { prompt: { label: P, type: text } }
                        value: !Input { name: promt }
                    YAML,
                '"!Input" needs the "name" of a field. Available: prompt.',
            ],
            'button with invalid field' => [
                <<<'YAML'
                    integrations:
                      test: !FieldButton
                        field: pages.title
                        label: T
                        fields: { prompt: { label: P, type: link } }
                        value: !FieldValue
                    YAML,
                'must be one of: check, input, number, select, text.',
            ],
            'folder button with field value' => [
                <<<'YAML'
                    integrations:
                      test: !FolderButton
                        label: T
                        value: !FieldValue
                    YAML,
                '"!FieldValue" cannot be used here',
            ],
            'widget that saves a file' => [
                <<<'YAML'
                    integrations:
                      test: !DashboardWidget
                        label: T
                        value: !SaveFile { value: x, name: x }
                    YAML,
                '"!SaveFile" cannot be used here',
            ],
            'information that saves a file' => [
                <<<'YAML'
                    integrations:
                      test: !FieldInformation
                        field: pages.title
                        label: T
                        value: !SaveFile { value: x, name: x }
                    YAML,
                '"!SaveFile" cannot be used here',
            ],
            'content element that saves a file' => [
                <<<'YAML'
                    integrations:
                      test: !ItemContentElement
                        label: T
                        value: !SaveFile { value: x, name: x }
                    YAML,
                '"!SaveFile" cannot be used here',
            ],
            'cache that saves a file' => [
                <<<'YAML'
                    integrations:
                      test: !FolderButton
                        label: T
                        value: !Cache
                          lifetime: 60
                          value: !SaveFile { value: x, name: x }
                    YAML,
                '"!SaveFile" cannot be inside of "!Cache"',
            ],
            'no arguments' => ['integrations: { test: !FieldButton }', '"!FieldButton" needs named arguments.'],
        ];
    }

    #[Test]
    #[DataProvider('invalidIntegrationDataProvider')]
    public function invalidIntegrationIsExplained(string $yaml, string $expectedMessage): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->process($yaml);
    }

    #[Test]
    public function differentIntegrationsCanBeMixed(): void
    {
        $container = $this->process(<<<'YAML'
            integrations:
              shorten: !FieldButton
                field: tt_content.header
                label: 'Shorten'
                value: !FieldValue
              weather: !ItemContentElement
                label: 'Weather'
                value: !JsonRequest { url: 'https://example.com' }
              events: !ListContentElement
                label: 'Events'
                value: !JsonRequest { url: 'https://example.com' }
            YAML);

        self::assertCount(1, $container->findTaggedServiceIds(FieldButtonRegistry::class));
        self::assertSame(
            [false, true],
            array_map(
                static fn(array $tags): bool => $tags[0]['configuration']['isList'],
                array_values($container->findTaggedServiceIds(ContentElementPass::TAG))
            )
        );
    }

    #[Test]
    public function paginationIsOnlyForLists(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Unknown named parameter $pagination');

        $this->process(<<<'YAML'
            integrations:
              test: !ItemContentElement
                label: 'Test'
                value: !CustomValue
                pagination: { itemsPerPage: 5 }
            YAML);
    }

    #[Test]
    public function classMustBeProviderOrTransformer(): void
    {
        $container = new ContainerBuilder();
        $container->register(NotInvokable::class)->addTag(YamlPass::TAG, ['name' => 'Test']);

        $this->expectExceptionCode(1767267943);

        (new YamlPass([], []))->process($container);
    }

    #[Test]
    public function emptyFileIsAccepted(): void
    {
        self::assertSame([], $this->process('')->findTaggedServiceIds(FieldButtonRegistry::class));
    }

    #[Test]
    public function stepsWithoutCacheAreNotWrapped(): void
    {
        $steps = $this->getButtonValue('!Steps [ !FieldValue, !Base64Encode, !Base64Encode ]');

        self::assertCount(3, $steps->getArgument('$steps'));
    }

    private function getButtonValue(string $value): Definition
    {
        return $this->getValue($this->processFieldButton($value));
    }

    private function getValue(ContainerBuilder $container): Definition
    {
        return $container->getDefinition('highlevel.my_extension.test')->getArgument('$value');
    }
}
