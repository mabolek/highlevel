<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Mabolek\Highlevel\Integration\ContentElement\ContentElementIntegration;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonIntegration;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\CustomValue;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\ElementData;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FieldInformation;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FileName;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\UpperCase;
use Mabolek\Highlevel\Value\Flow\Cache;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\FileContent;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\PageNumber;
use Mabolek\Highlevel\Value\Source\PageOffset;
use Mabolek\Highlevel\Value\Source\RestRequest;
use Mabolek\Highlevel\Value\Source\Setting;
use Mabolek\Highlevel\Value\Transform\Base64Encode;
use Mabolek\Highlevel\Value\Transform\StdWrap;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

abstract class YamlPassTestCase extends UnitTestCase
{
    private const OBJECTS = [
        'Base64Encode' => Base64Encode::class,
        'Cache' => Cache::class,
        'FieldValue' => FieldValue::class,
        'FileContent' => FileContent::class,
        'Input' => Input::class,
        'ItemId' => ItemId::class,
        'ItemsPerPage' => ItemsPerPage::class,
        'PageNumber' => PageNumber::class,
        'PageOffset' => PageOffset::class,
        'Previous' => Previous::class,
        'RestRequest' => RestRequest::class,
        'Setting' => Setting::class,
        'StdWrap' => StdWrap::class,
        'Steps' => Steps::class,
        'CustomValue' => CustomValue::class,
        'ElementData' => ElementData::class,
        'FieldInformation' => FieldInformation::class,
        'FileName' => FileName::class,
        'UpperCase' => UpperCase::class,
    ];

    protected function process(string $yaml): ContainerBuilder
    {
        $file = tempnam(sys_get_temp_dir(), 'highlevel');
        self::assertIsString($file);
        file_put_contents($file, $yaml);

        $container = new ContainerBuilder();

        foreach (self::OBJECTS as $name => $class) {
            $container->register($class)->addTag(YamlPass::TAG, ['object' => $name]);
        }

        try {
            (new YamlPass(
                ['my_extension' => $file],
                [new FieldButtonIntegration(), new ContentElementIntegration()]
            ))->process($container);
        } finally {
            unlink($file);
        }

        return $container;
    }

    protected function processFieldButton(string $value): ContainerBuilder
    {
        return $this->process(
            "fieldButtons:\n  test:\n    field: tt_content.header\n    label: 'Test'\n    value: " . $value
        );
    }

    protected function processContentElement(string $value): ContainerBuilder
    {
        return $this->process(<<<YAML
            listContentElements:
              test:
                label: 'Test'
                fields:
                  city: { label: 'City', type: input }
                  limit: { label: 'Limit', type: number }
                value: {$value}
            YAML);
    }
}
