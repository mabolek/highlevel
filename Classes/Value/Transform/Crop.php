<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Text\TextCropper;

/**
 * Shortens a text. Use CropHtml if it contains tags.
 */
#[YamlValue('Crop')]
final readonly class Crop extends TextTransform
{
    /**
     * @param int|ValueProvider $maxCharacters A negative number keeps the end of the text
     * @param string $append Only added if something was removed
     */
    public function __construct(
        private TextCropper $cropper,
        string|ValueProvider $value,
        private int|ValueProvider $maxCharacters,
        private string $append = '…',
        private bool $respectWordBoundaries = true,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return $this->cropper->crop(
            $value,
            (int)ValueResolver::text($this->maxCharacters, $context),
            $this->append,
            $this->respectWordBoundaries
        );
    }
}
