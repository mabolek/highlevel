<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\Cache\WholeContext;
use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Value\Flow\Cache;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\File;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Pagination\PageOffset;
use Mabolek\Highlevel\Value\Source\RecordField;
use Mabolek\Highlevel\Value\Source\Request\JsonRequest;
use Mabolek\Highlevel\Value\Source\Setting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DependencyInjection\Definition;

/**
 * A missing dependency means that somebody gets the cached result of somebody else.
 */
final class YamlPassCacheTest extends YamlPassTestCase
{
    public static function buttonDependenciesDataProvider(): array
    {
        return [
            'nothing' => ["!JsonRequest { url: 'https://example.com' }", []],
            'other request' => ["!XmlRequest { url: 'https://example.com', lists: [item] }", []],
            'field value' => ['!Base64Encode { value: !FieldValue }', [FieldValue::class]],
            'file' => ['!Base64Encode { value: !FileContent }', [File::class]],
            'setting deep in a request' => [
                "!JsonRequest { url: 'https://example.com', method: POST, "
                    . 'data: { a: { b: !Setting { extension: a, name: b } } } }',
                [Setting::class],
            ],
            'request in a request' => [
                "!JsonRequest { url: 'https://example.com', query: { a: "
                    . "!JsonRequest { url: 'https://example.org', query: { b: !FieldValue } } } }",
                [FieldValue::class],
            ],
            'cache in a cache' => [
                '!Cache { lifetime: 5, value: !Base64Encode { value: !FieldValue } }',
                [FieldValue::class],
            ],
            'first step reads the field' => ['!Steps [ !Base64Encode, !Base64Encode ]', [Previous::class]],
            'later steps only depend on earlier ones' => [
                '!Steps [ !FileContent, !Base64Encode, !Base64Encode ]',
                [File::class],
            ],
            'later step reads something else' => [
                '!Steps [ !FileContent, !IfEmpty { then: !FieldValue } ]',
                [File::class, FieldValue::class],
            ],
            'nested steps' => [
                '!Steps [ !FileContent, !Steps [ !Base64Encode, !Base64Encode ] ]',
                [File::class],
            ],
            'class with text parameter' => ['!UpperCase { value: !FieldValue }', [FieldValue::class]],
            'class with file parameter' => ['!FileName', [File::class]],
            'class with context parameter' => ['!FieldDescription { value: a }', [WholeContext::class]],
            'argument of a class' => [
                '!Wrap { value: a, before: !FieldValue, after: !CustomValue }',
                [FieldValue::class, WholeContext::class],
            ],
            'conditions and all branches' => [
                '!If { condition: !All [ !IsEqual { value: !FieldValue, to: !File } ], then: a, '
                    . 'elseIf: [ { condition: !CustomValue, then: a } ], else: !RecordField { name: a } }',
                [FieldValue::class, File::class, WholeContext::class, RecordField::class],
            ],
            'label' => [
                "!JsonRequest { url: 'https://example.com', query: { a: !Translatable 'LLL:b' } }",
                [Label::class],
            ],
            'translatable structure' => [
                "!Translatable { a: 'LLL:b', c: !FieldValue }",
                [Label::class, FieldValue::class],
            ],
            'switch' => [
                '!Switch { value: !FieldValue, cases: { a: !FileContent }, default: !StopQuietly }',
                [FieldValue::class, File::class],
            ],
            'step without else goes on with what it has' => [
                '!Steps [ !If { condition: !FileContent, then: !StopQuietly }, !Trim ]',
                [File::class, Previous::class],
            ],
            'unknown value provider' => ['!CustomValue', [WholeContext::class]],
            'transforming adds nothing' => [
                '!Wrap { value: !Crop { value: !FieldValue, maxCharacters: 5 }, after: !FileContent }',
                [FieldValue::class, File::class],
            ],
        ];
    }

    #[Test]
    #[DataProvider('buttonDependenciesDataProvider')]
    public function cacheOfButtonKnowsWhatTheValueReads(string $value, array $expected): void
    {
        self::assertSame($expected, $this->getDependencies($this->getButtonCache($value)));
    }

    public static function elementDependenciesDataProvider(): array
    {
        $request = "!JsonRequest { url: 'https://example.com', cache: { lifetime: 5 }, query: { a: %s } }";

        return [
            'input' => [sprintf($request, '!Input { name: city }'), [Input::class]],
            'two inputs' => [
                sprintf($request, '[ !Input { name: city }, !Input { name: limit } ]'),
                [Input::class, Input::class],
            ],
            'class with context parameter' => [
                '!Cache { lifetime: 5, value: !ElementData { value: a } }',
                [WholeContext::class],
            ],
        ];
    }

    #[Test]
    #[DataProvider('elementDependenciesDataProvider')]
    public function cacheOfContentElementKnowsWhatTheDataReads(string $value, array $expected): void
    {
        $definition = $this->processContentElement($value)->getDefinition('highlevel.my_extension.contentElement.test');

        self::assertSame(Cache::class, $definition->getClass());
        self::assertSame($expected, $this->getDependencies($definition));
    }

    #[Test]
    public function cacheKnowsPageAndItem(): void
    {
        $container = $this->process(<<<'YAML'
            integrations:
              test: !ListContentElement
                label: 'Test'
                value: !JsonRequest { url: 'https://example.com', query: { a: !PageOffset }, cache: { lifetime: 5 } }
                pagination: { items: data, total: total }
                singleView:
                  value: !JsonRequest
                    url: 'https://example.com/{id}'
                    urlVariables: { id: !ItemId }
                    cache: { lifetime: 5 }
            YAML);

        self::assertSame(
            [PageOffset::class],
            $this->getDependencies($container->getDefinition('highlevel.my_extension.contentElement.test'))
        );
        self::assertSame(
            [ItemId::class],
            $this->getDependencies($container->getDefinition('highlevel.my_extension.contentElement.test.singleView'))
        );
    }

    #[Test]
    public function sameValueSharesCacheRegardlessOfLifetime(): void
    {
        self::assertSame(
            $this->getButtonCache('!Base64Encode { value: !FieldValue }')->getArgument('$configuration'),
            $this->getButtonCache('!Base64Encode { value: !FieldValue }', 10)->getArgument('$configuration')
        );
    }

    #[Test]
    public function differentConfigurationHasDifferentCache(): void
    {
        $configurations = array_map(
            fn(string $value): string => $this->getButtonCache($value)->getArgument('$configuration'),
            [
                "!JsonRequest { url: 'https://example.com' }",
                "!JsonRequest { url: 'https://example.org' }",
                "!JsonRequest { url: 'https://example.com', method: POST }",
                "!JsonRequest { url: 'https://example.com', query: { a: !FieldValue } }",
                "!JsonRequest { url: 'https://example.com', query: { b: !FieldValue } }",
                '!UpperCase { value: !FieldValue }',
                "!UpperCase { value: !FieldValue, suffix: '!' }",
            ]
        );

        self::assertSame($configurations, array_unique($configurations));
    }

    #[Test]
    public function cacheStepTakesThePlaceOfAllStepsBeforeIt(): void
    {
        $steps = $this->getAction(
            '!Steps [ !FieldValue, !Base64Encode, !Cache { lifetime: 5, stale: 6 }, !Base64Encode ]'
        )->getArgument('$steps');

        self::assertCount(2, $steps);
        self::assertSame(Cache::class, $steps[0]->getClass());
        self::assertSame([5, 6], [$steps[0]->getArgument('$lifetime'), $steps[0]->getArgument('$stale')]);
        self::assertSame(Steps::class, $steps[0]->getArgument('$value')->getClass());
        self::assertCount(2, $steps[0]->getArgument('$value')->getArgument('$steps'));
    }

    #[Test]
    public function cacheOfRequestWrapsRequest(): void
    {
        $cache = $this->getAction("!JsonRequest { url: 'https://example.com', cache: { lifetime: 5, stale: 6 } }");

        self::assertSame(Cache::class, $cache->getClass());
        self::assertSame(JsonRequest::class, $cache->getArgument('$value')->getClass());
        self::assertArrayNotHasKey('$cache', $cache->getArgument('$value')->getArguments());
    }

    private function getButtonCache(string $value, int $lifetime = 5): Definition
    {
        return $this->getAction('!Cache { lifetime: ' . $lifetime . ', value: ' . $value . ' }');
    }

    private function getAction(string $value): Definition
    {
        return $this->processFieldButton($value)
            ->getDefinition('highlevel.my_extension.test')
            ->getArgument('$value');
    }

    /**
     * @return list<string> Class names
     */
    private function getDependencies(Definition $cache): array
    {
        return array_map(
            static fn(Definition $dependency): string => (string)$dependency->getClass(),
            $cache->getArgument('$dependencies')
        );
    }
}
