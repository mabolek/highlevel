<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Mabolek\Highlevel\DependencyInjection\YamlPass;
use Mabolek\Highlevel\Integration\Button\ButtonIntegration;
use Mabolek\Highlevel\Integration\ContentElement\ContentElementIntegration;
use Mabolek\Highlevel\Integration\DashboardWidget\DashboardWidgetIntegration;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonIntegration;
use Mabolek\Highlevel\Integration\FieldInformation\FieldInformationIntegration;
use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\CustomValue;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\ElementData;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FieldDescription;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\FileName;
use Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures\UpperCase;
use Mabolek\Highlevel\Value\Condition\All;
use Mabolek\Highlevel\Value\Condition\Any;
use Mabolek\Highlevel\Value\Condition\IsEmpty;
use Mabolek\Highlevel\Value\Condition\IsEqual;
use Mabolek\Highlevel\Value\Condition\Not;
use Mabolek\Highlevel\Value\Flow\Cache;
use Mabolek\Highlevel\Value\Flow\IfElse;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Flow\StopQuietly;
use Mabolek\Highlevel\Value\Flow\StopWithError;
use Mabolek\Highlevel\Value\Flow\SwitchCase;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\File;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Source\ItemId;
use Mabolek\Highlevel\Value\Source\Language;
use Mabolek\Highlevel\Value\Source\Pagination\ItemsPerPage;
use Mabolek\Highlevel\Value\Source\Pagination\PageNumber;
use Mabolek\Highlevel\Value\Source\Pagination\PageOffset;
use Mabolek\Highlevel\Value\Source\RecordField;
use Mabolek\Highlevel\Value\Source\Request\HttpRequest;
use Mabolek\Highlevel\Value\Source\Request\JsonRequest;
use Mabolek\Highlevel\Value\Source\Request\XmlRequest;
use Mabolek\Highlevel\Value\Source\Setting;
use Mabolek\Highlevel\Value\Transform\Base64Encode;
use Mabolek\Highlevel\Value\Transform\ChangeCase;
use Mabolek\Highlevel\Value\Transform\Crop;
use Mabolek\Highlevel\Value\Transform\Extract;
use Mabolek\Highlevel\Value\Transform\FileContent;
use Mabolek\Highlevel\Value\Transform\IfEmpty;
use Mabolek\Highlevel\Value\Transform\JsonDecode;
use Mabolek\Highlevel\Value\Transform\JsonEncode;
use Mabolek\Highlevel\Value\Transform\ResizeImage;
use Mabolek\Highlevel\Value\Transform\SaveFile;
use Mabolek\Highlevel\Value\Transform\StripHtml;
use Mabolek\Highlevel\Value\Transform\Trim;
use Mabolek\Highlevel\Value\Transform\Wrap;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

abstract class YamlPassTestCase extends UnitTestCase
{
    private const VALUES = [
        'All' => All::class,
        'Any' => Any::class,
        'Base64Encode' => Base64Encode::class,
        'Cache' => Cache::class,
        'ChangeCase' => ChangeCase::class,
        'Crop' => Crop::class,
        'If' => IfElse::class,
        'IsEmpty' => IsEmpty::class,
        'IsEqual' => IsEqual::class,
        'Not' => Not::class,
        'StopQuietly' => StopQuietly::class,
        'StopWithError' => StopWithError::class,
        'Switch' => SwitchCase::class,
        'Translatable' => Label::class,
        'FieldValue' => FieldValue::class,
        'Extract' => Extract::class,
        'File' => File::class,
        'FileContent' => FileContent::class,
        'JsonDecode' => JsonDecode::class,
        'JsonEncode' => JsonEncode::class,
        'IfEmpty' => IfEmpty::class,
        'Input' => Input::class,
        'ItemId' => ItemId::class,
        'ItemsPerPage' => ItemsPerPage::class,
        'Language' => Language::class,
        'PageNumber' => PageNumber::class,
        'PageOffset' => PageOffset::class,
        'Previous' => Previous::class,
        'RecordField' => RecordField::class,
        'HttpRequest' => HttpRequest::class,
        'JsonRequest' => JsonRequest::class,
        'XmlRequest' => XmlRequest::class,
        'ResizeImage' => ResizeImage::class,
        'SaveFile' => SaveFile::class,
        'Setting' => Setting::class,
        'Steps' => Steps::class,
        'StripHtml' => StripHtml::class,
        'Trim' => Trim::class,
        'Wrap' => Wrap::class,
        'CustomValue' => CustomValue::class,
        'ElementData' => ElementData::class,
        'FieldDescription' => FieldDescription::class,
        'FileName' => FileName::class,
        'UpperCase' => UpperCase::class,
    ];

    /**
     * @param string ...$yaml The content of the file in one or more extensions
     */
    protected function process(string ...$yaml): ContainerBuilder
    {
        $files = [];

        foreach ($yaml as $index => $content) {
            $file = tempnam(sys_get_temp_dir(), 'highlevel');
            self::assertIsString($file);
            file_put_contents($file, $content);
            $files[$index === 0 ? 'my_extension' : 'extension_' . $index] = $file;
        }

        $container = new ContainerBuilder();

        foreach (self::VALUES as $name => $class) {
            $container->register($class)->addTag(YamlPass::TAG, ['name' => $name]);
        }

        try {
            (new YamlPass(
                $files,
                [
                    new FieldButtonIntegration(),
                    new FieldInformationIntegration(),
                    new ButtonIntegration(),
                    new DashboardWidgetIntegration(),
                    new ContentElementIntegration(),
                ]
            ))->process($container);
        } finally {
            array_map(unlink(...), $files);
        }

        return $container;
    }

    protected function processFieldButton(string $value): ContainerBuilder
    {
        return $this->process(
            "integrations:\n  test: !FieldButton\n    field: tt_content.header\n    label: 'Test'\n    value: " . $value
        );
    }

    protected function processContentElement(string $value): ContainerBuilder
    {
        return $this->process(<<<YAML
            integrations:
              test: !ListContentElement
                label: 'Test'
                fields:
                  city: { label: 'City', type: input }
                  limit: { label: 'Limit', type: number }
                value: {$value}
            YAML);
    }
}
