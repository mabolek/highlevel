<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Value;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\File\ExtensionDetector;
use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Mabolek\Highlevel\Value\Transform\Option\ImageFormat;
use Mabolek\Highlevel\Value\Transform\ResizeImage;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Imaging\GraphicalFunctions;
use TYPO3\CMS\Core\Imaging\ImageProcessingResult;

/**
 * Only tests how TYPO3 is used. TYPO3 has its own tests for the image processing.
 */
final class ResizeImageTest extends AbstractHighlevelTestCase
{
    /** A PNG image with 1 x 1 pixels */
    private const IMAGE = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5E'
        . 'rkJggg==';

    #[Test]
    public function imageIsResizedByTypo3(): void
    {
        $image = base64_decode(self::IMAGE, true);
        $target = $this->instancePath . '/typo3temp/small.jpg';
        $source = '';
        file_put_contents($target, 'small image');

        $graphicalFunctions = $this->createMock(GraphicalFunctions::class);
        $graphicalFunctions->expects(self::once())->method('resize')->willReturnCallback(
            static function (string $file, string $extension, mixed ...$arguments) use ($image, $target, &$source) {
                $source = $file;

                self::assertStringEndsWith('.png', $file);
                self::assertStringEqualsFile($file, $image);
                self::assertSame('jpg', $extension);
                self::assertContains(['maxW' => 100, 'maxH' => 50], $arguments);

                return new ImageProcessingResult($target, 100, 50);
            }
        );

        self::assertSame('small image', $this->resize($image, ImageFormat::Jpg, $graphicalFunctions));
        self::assertNotSame('', $source);
        self::assertFileDoesNotExist($source);
        self::assertFileDoesNotExist($target);
    }

    #[Test]
    public function smallImageIsNotChanged(): void
    {
        $image = base64_decode(self::IMAGE, true);

        self::assertSame($image, $this->resize($image));
    }

    #[Test]
    public function originalIsNotUsedIfItIsTooLarge(): void
    {
        // This is what TYPO3 does if image processing is turned off.
        $graphicalFunctions = self::createStub(GraphicalFunctions::class);
        $graphicalFunctions->method('resize')->willReturnCallback(
            static fn(string $file): ImageProcessingResult => new ImageProcessingResult($file, 101, 50)
        );

        $this->expectExceptionCode(1767267911);

        $this->resize(base64_decode(self::IMAGE, true), graphicalFunctions: $graphicalFunctions);
    }

    #[Test]
    public function otherContentThrowsException(): void
    {
        $this->expectExceptionCode(1767267911);

        $this->resize('Just a text');
    }

    #[Test]
    public function svgNeedsFormat(): void
    {
        $this->expectExceptionCode(1767267910);

        $this->resize('<svg xmlns="http://www.w3.org/2000/svg" width="900" height="900"></svg>');
    }

    private function resize(
        string $content,
        ?ImageFormat $format = null,
        ?GraphicalFunctions $graphicalFunctions = null,
    ): string {
        $value = new ResizeImage(
            $graphicalFunctions ?? $this->get(GraphicalFunctions::class),
            $this->get(ExtensionDetector::class),
            $content,
            100,
            50,
            $format
        );

        return (string)$value->resolve(new FieldContext('tt_content', 'header', '1', '', [], new ServerRequest()));
    }
}
