<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional\Value;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Tests\Functional\AbstractHighlevelTestCase;
use Mabolek\Highlevel\Value\Transform\Option\ImageFormat;
use Mabolek\Highlevel\Value\Transform\ResizeImage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;

final class ResizeImageTest extends AbstractHighlevelTestCase
{
    public static function sizeDataProvider(): array
    {
        return [
            'wide' => ['png', 400, 200, 100, 100, null, [100, 50, IMAGETYPE_PNG]],
            'high' => ['jpeg', 200, 400, 100, 100, null, [50, 100, IMAGETYPE_JPEG]],
            'only too wide' => ['gif', 400, 20, 100, 100, null, [100, 5, IMAGETYPE_GIF]],
            'webp' => ['webp', 400, 200, 100, 100, null, [100, 50, IMAGETYPE_WEBP]],
            'bmp' => ['bmp', 400, 200, 100, 100, null, [100, 50, IMAGETYPE_BMP]],
            'other format' => ['png', 400, 200, 100, 100, ImageFormat::Jpg, [100, 50, IMAGETYPE_JPEG]],
            'small image in other format' => ['png', 40, 20, 100, 100, ImageFormat::Webp, [40, 20, IMAGETYPE_WEBP]],
        ];
    }

    #[Test]
    #[DataProvider('sizeDataProvider')]
    public function imageIsResized(
        string $type,
        int $width,
        int $height,
        int $maxWidth,
        int $maxHeight,
        ?ImageFormat $format,
        array $expected,
    ): void {
        $this->skipWithoutImageProcessing();

        $result = $this->resize(self::createImage($type, $width, $height), $maxWidth, $maxHeight, $format);
        $size = getimagesizefromstring($result);

        self::assertIsArray($size);
        self::assertSame($expected, array_slice($size, 0, 3));
    }

    #[Test]
    public function smallImageIsNotChanged(): void
    {
        $image = self::createImage('png', 100, 100);

        self::assertSame($image, $this->resize($image, 100, 100, null));
        self::assertSame($image, $this->resize($image, 100, 100, ImageFormat::Png));
    }

    public static function invalidDataProvider(): array
    {
        return [
            'nothing' => [''],
            'text' => ['Just a text'],
            'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="900" height="900"></svg>'],
        ];
    }

    #[Test]
    #[DataProvider('invalidDataProvider')]
    public function otherContentThrowsException(string $content): void
    {
        $this->expectExceptionCode(1767267910);

        $this->resize($content, 100, 100, null);
    }

    #[Test]
    public function originalIsNotUsedIfImageProcessingIsTurnedOff(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_enabled'] = false;

        $this->expectExceptionCode(1767267911);

        $this->resize(self::createImage('png', 200, 200), 100, 100, null);
    }

    #[Test]
    public function temporaryFilesAreRemoved(): void
    {
        $this->skipWithoutImageProcessing();

        $files = fn(): array => [
            ...(array)glob($this->instancePath . '/typo3temp/var/transient/*'),
            ...(array)glob($this->instancePath . '/typo3temp/assets/images/*'),
        ];
        $before = $files();

        $this->resize(self::createImage('png', 200, 200), 100, 100, null);

        self::assertSame($before, $files());
    }

    private function resize(string $content, int $maxWidth, int $maxHeight, ?ImageFormat $format): string
    {
        $context = new FieldContext('tt_content', 'header', '1', '', [], new ServerRequest());

        return (string)(new ResizeImage($content, $maxWidth, $maxHeight, $format))->resolve($context);
    }

    private static function createImage(string $type, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        self::assertInstanceOf(\GdImage::class, $image);
        ob_start();
        ('image' . $type)($image);

        return (string)ob_get_clean();
    }
}
