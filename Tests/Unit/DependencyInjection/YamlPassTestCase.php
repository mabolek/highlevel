<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\CustomValue;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\ElementData;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FieldInformation;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FileName;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\UpperCase;
use Mabolek\Highlevel\Value\Base64Encode;
use Mabolek\Highlevel\Value\Cache;
use Mabolek\Highlevel\Value\FieldValue;
use Mabolek\Highlevel\Value\FileContent;
use Mabolek\Highlevel\Value\Input;
use Mabolek\Highlevel\Value\ItemId;
use Mabolek\Highlevel\Value\ItemsPerPage;
use Mabolek\Highlevel\Value\PageNumber;
use Mabolek\Highlevel\Value\PageOffset;
use Mabolek\Highlevel\Value\Previous;
use Mabolek\Highlevel\Value\RestRequest;
use Mabolek\Highlevel\Value\Setting;
use Mabolek\Highlevel\Value\StdWrap;
use Mabolek\Highlevel\Value\Steps;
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
            (new YamlPass(['my_extension' => $file]))->process($container);
        } finally {
            unlink($file);
        }

        return $container;
    }

    protected function processAction(string $action): ContainerBuilder
    {
        return $this->process(
            "fieldButtons:\n  test:\n    field: tt_content.header\n    label: 'Test'\n    action: " . $action
        );
    }

    protected function processData(string $data): ContainerBuilder
    {
        return $this->process(<<<YAML
            contentElements:
              test:
                label: 'Test'
                fields:
                  city: { label: 'City', type: input }
                  limit: { label: 'Limit', type: number }
                data: {$data}
            YAML);
    }
}
