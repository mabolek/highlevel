<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Transform\Option\PadSide;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Makes a text longer, for example "7" to "007".
 */
#[YamlValue('Pad')]
final readonly class Pad extends TextTransform
{
    public function __construct(
        string|ValueProvider $value,
        private int $length,
        private string $with = ' ',
        private PadSide $side = PadSide::Right,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return StringUtility::multibyteStringPad($value, $this->length, $this->with, match ($this->side) {
            PadSide::Left => STR_PAD_LEFT,
            PadSide::Right => STR_PAD_RIGHT,
            PadSide::Both => STR_PAD_BOTH,
        });
    }
}
