<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\DependencyInjection\NamedValues;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonRegistry;
use Mabolek\Highlevel\Value\Transform\Trim;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;

final class NamedValuesTest extends YamlPassTestCase
{
    private const NAMED_VALUES = <<<'YAML'
        Api: !JsonRequest
          url: 'https://api.example.com/{resource}'
          headers: { X-API-Key: secret, Accept: application/json }
          cache: { lifetime: 900, stale: 3600 }
          json: { filter: { city: Oslo, limit: 5 }, tags: [a, b] }
        EventsApi: !Api { urlVariables: { resource: events } }
        Teaser: !Crop { maxCharacters: 10, append: '' }
        Clean: !Steps [!Trim, !ChangeCase { to: upper }]
        Remember: !Cache { lifetime: 60 }
        City: !Input { name: city }
        YAML;

    public static function expandDataProvider(): array
    {
        return [
            'no arguments' => ['!Remember', '!Cache { lifetime: 60 }'],
            'empty arguments' => ['!Remember {}', '!Cache { lifetime: 60 }'],
            'additional argument' => ['!Remember { stale: 5 }', '!Cache { lifetime: 60, stale: 5 }'],
            'argument replaces preset' => ['!Remember { lifetime: 5 }', '!Cache { lifetime: 5 }'],
            'name inside another value' => [
                '!Base64Encode { value: !City }',
                '!Base64Encode { value: !Input { name: city } }',
            ],
            'name in an argument of a name' => [
                '!Remember { value: !City }',
                '!Cache { lifetime: 60, value: !Input { name: city } }',
            ],
            'name in a list' => ['[!City, text]', '[!Input { name: city }, text]'],
            'steps' => ['!Clean', '!Steps [!Trim, !ChangeCase { to: upper }]'],
            'maps are merged, everything else is replaced' => [
                <<<'YAML'
                    !Api
                      headers: { Accept: text/json, X-Trace: 1 }
                      cache: ~
                      json: { filter: { limit: 10 }, tags: [c] }
                    YAML,
                <<<'YAML'
                    !JsonRequest
                      url: 'https://api.example.com/{resource}'
                      headers: { X-API-Key: secret, Accept: text/json, X-Trace: 1 }
                      cache: ~
                      json: { filter: { city: Oslo, limit: 10 }, tags: [c] }
                    YAML,
            ],
            'name based on another name' => [
                '!EventsApi { cache: { lifetime: 5 }, headers: {}, json: {} }',
                <<<'YAML'
                    !JsonRequest
                      url: 'https://api.example.com/{resource}'
                      headers: {}
                      cache: { lifetime: 5, stale: 3600 }
                      json: {}
                      urlVariables: { resource: events }
                    YAML,
            ],
        ];
    }

    #[Test]
    #[DataProvider('expandDataProvider')]
    public function namesAreReplaced(string $value, string $expected): void
    {
        $subject = new NamedValues([]);

        foreach (Yaml::parse(self::NAMED_VALUES, Yaml::PARSE_CUSTOM_TAGS) as $name => $namedValue) {
            $subject->add($name, $namedValue, 'Highlevel.yaml');
        }

        self::assertSame(
            serialize($this->parse($expected)),
            serialize($subject->expand($this->parse($value)))
        );
    }

    private function parse(string $value): mixed
    {
        return Yaml::parse('value: ' . $value, Yaml::PARSE_CUSTOM_TAGS)['value'];
    }

    #[Test]
    public function namedValueIsTheSameAsWritingItOut(): void
    {
        $button = "integrations:\n  test: !FieldButton\n    field: tt_content.header\n    label: 'Test'\n    value: ";
        $named = $this->process(
            "values:\n  Request: !JsonRequest { url: 'https://example.com', cache: { lifetime: 60 } }\n"
            . $button . '!Request { query: { text: !FieldValue } }'
        );
        $written = $this->process(
            $button . "!JsonRequest { url: 'https://example.com', cache: { lifetime: 60 }, "
            . 'query: { text: !FieldValue } }'
        );

        self::assertEquals(
            $written->getDefinition('highlevel.my_extension.test'),
            $named->getDefinition('highlevel.my_extension.test')
        );
    }

    #[Test]
    public function namesOfOtherExtensionsCanBeUsedInAnyOrder(): void
    {
        $container = $this->process(
            "integrations:\n  test: !FieldButton\n    field: tt_content.header\n    label: 'Test'\n    value: !Second",
            "values:\n  Second: !First { append: '' }",
            "values:\n  First: !Crop { value: !FieldValue, maxCharacters: 5 }"
        );

        self::assertTrue($container->hasDefinition('highlevel.my_extension.test'));
    }

    #[Test]
    public function fieldsAndPaginationCanUseNames(): void
    {
        $container = $this->process(<<<'YAML'
            values:
              TextFields: !Setting { extension: my_extension, name: fields }
              PerPage: !Input { name: perPage }
              Offset: !PageOffset
            integrations:
              test: !FieldButton
                field: !TextFields
                label: 'Test'
                value: !FieldValue
              news: !ListContentElement
                label: 'News'
                fields: { perPage: { label: 'Items', type: number } }
                value: !JsonRequest { url: 'https://example.com', query: { offset: !Offset } }
                pagination: { itemsPerPage: !PerPage, items: data, total: total }
            YAML);

        self::assertTrue($container->hasDefinition('highlevel.my_extension.contentElement.news'));
        self::assertSame(
            ['my_extension', 'fields'],
            $container->getDefinition('highlevel.my_extension.test')->getTag(FieldButtonRegistry::class)[0]['setting']
        );
    }

    public static function invalidDataProvider(): array
    {
        $button = "\nintegrations:\n  test: !FieldButton\n    field: tt_content.header\n    label: 'Test'\n    value: ";

        return [
            'name of a class' => [
                ['values: { Trim: !FieldValue }'],
                'The name is already used in ' . Trim::class,
            ],
            'name in two extensions' => [
                ['values: { Text: !FieldValue }', 'values: { Text: !FieldValue }'],
                'The name is already used in /',
            ],
            'invalid name' => [['values: { "My Text": !FieldValue }'], '"My Text" is not a valid name'],
            'not a tag' => [['values: { Text: abc }'], 'It must be a tag'],
            'unknown value that is never used' => [
                ['values: { Text: !Steps [!FieldValue, !Unknown] }'],
                'Unknown value "!Unknown". Available: !Base64Encode',
            ],
            'circle' => [
                ['values: { A: !Cache { value: !B }, B: !Steps [!C], C: !A }'],
                'circle: !A → !B → !C → !A.',
            ],
            'uses itself in an argument' => [['values: { A: !A { value: !A } }'], 'circle: !A → !A.'],
            'arguments for steps' => [
                ['values: { Clean: !Steps [!Trim] }' . $button . '!Clean { value: !FieldValue }'],
                '"!Clean" stands for "!Steps" and therefore takes no arguments.',
            ],
            'list as arguments' => [
                ['values: { Text: !Trim }' . $button . '!Text [!FieldValue]'],
                '"!Text" needs named arguments.',
            ],
            'not available in buttons' => [
                ['values: { City: !Input { name: city } }' . $button . '!City'],
                '"!Input" cannot be used here without "fields".',
            ],
        ];
    }

    /**
     * @param list<string> $yaml
     */
    #[Test]
    #[DataProvider('invalidDataProvider')]
    public function mistakeIsExplained(array $yaml, string $expectedMessage): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->process(...$yaml);
    }
}
