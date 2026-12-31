<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Transform\Option\ImageFormat;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Imaging\GraphicalFunctions;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Makes the content of an image file smaller, with the image processing that is configured in TYPO3. The proportions
 * stay the same. Images that already fit are not changed.
 */
#[YamlValue('ResizeImage')]
final readonly class ResizeImage extends TextTransform
{
    /**
     * @param int $maxWidth In pixels
     * @param int $maxHeight In pixels
     * @param ImageFormat|null $format Null to keep the format
     */
    public function __construct(
        string|ValueProvider $value,
        private int $maxWidth,
        private int $maxHeight,
        private ?ImageFormat $format = null,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        // Shorter content cannot be an image, and PHP complains about it.
        $size = strlen($value) < 12 ? false : getimagesizefromstring($value);

        // Since PHP 8.5, SVG files have a size as well.
        if ($size === false || $size['mime'] === 'image/svg+xml') {
            throw new \RuntimeException('Only images with pixels can be resized.', 1767267910);
        }

        $extension = str_replace('jpeg', 'jpg', image_type_to_extension($size[2], false));
        $newExtension = $this->format->value ?? $extension;
        $isTooLarge = $size[0] > $this->maxWidth || $size[1] > $this->maxHeight;

        if (!$isTooLarge && $extension === $newExtension) {
            return $value;
        }

        $source = GeneralUtility::tempnam('highlevel-', '.' . $extension);

        try {
            GeneralUtility::writeFile($source, $value);

            return $this->resize($source, $newExtension, $isTooLarge);
        } finally {
            GeneralUtility::unlink_tempfile($source);
        }
    }

    private function resize(string $source, string $extension, bool $isTooLarge): string
    {
        $result = GeneralUtility::makeInstance(GraphicalFunctions::class)->resize(
            $source,
            $extension,
            // With "m", these are maximum values, and the proportions stay the same.
            $isTooLarge ? $this->maxWidth . 'm' : '',
            $isTooLarge ? $this->maxHeight . 'm' : '',
            forceCreation: true
        );
        $target = $result?->getRealPath() ?? '';

        // If image processing is turned off, TYPO3 returns the original.
        if ($target === '' || $target === $source || !is_file($target)) {
            throw new \RuntimeException(
                'The image could not be resized. Check the image processing in the TYPO3 settings.',
                1767267911
            );
        }

        $content = (string)file_get_contents($target);
        unlink($target);

        return $content;
    }
}
