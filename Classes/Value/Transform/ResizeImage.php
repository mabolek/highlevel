<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\File\ExtensionDetector;
use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\Transform\Option\ImageFormat;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Imaging\GraphicalFunctions;
use TYPO3\CMS\Core\Imaging\ImageProcessingResult;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Makes an image smaller and returns its content. TYPO3 does all of the work, so its settings for images apply. The
 * proportions stay the same. Images that already fit are not changed.
 */
#[YamlValue('ResizeImage')]
final readonly class ResizeImage implements ValueTransformer
{
    /**
     * @param int $maxWidth In pixels
     * @param int $maxHeight In pixels
     * @param ImageFormat|null $format Null to keep the format
     */
    public function __construct(
        private GraphicalFunctions $graphicalFunctions,
        private ExtensionDetector $extensionDetector,
        private int $maxWidth,
        private int $maxHeight,
        private ?ImageFormat $format = null,
    ) {
    }

    public function __invoke(string|File $value): string
    {
        $value = $value instanceof File ? $value->getContents() : $value;
        $extension = $this->extensionDetector->detect($value)[0] ?? '';

        if ($extension === 'svg' && $this->format === null) {
            throw new LocalizedException('SVG files can only be resized with another "format".', 1767267910);
        }

        // TYPO3 needs the extension to recognize the image.
        $source = GeneralUtility::tempnam('highlevel-', '.' . $extension);

        try {
            GeneralUtility::writeFile($source, $value);

            return $this->getContent($source, $this->graphicalFunctions->resize(
                $source,
                $this->format->value ?? $extension,
                options: ['maxW' => $this->maxWidth, 'maxH' => $this->maxHeight]
            ));
        } finally {
            GeneralUtility::unlink_tempfile($source);
        }
    }

    private function getContent(string $source, ?ImageProcessingResult $result): string
    {
        // If image processing is turned off, TYPO3 returns the original.
        if (
            $result === null
            || $result->getWidth() > $this->maxWidth
            || $result->getHeight() > $this->maxHeight
        ) {
            throw new LocalizedException(
                'TYPO3 could not resize the image. Check the type of the file and the settings for images.',
                1767267911
            );
        }

        $path = $result->getRealPath();
        $content = (string)file_get_contents($path);

        if ($path !== $source) {
            unlink($path);
        }

        return $content;
    }
}
