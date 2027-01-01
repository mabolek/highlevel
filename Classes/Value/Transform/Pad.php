<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Transform\Option\PadSide;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Makes a text longer, for example "7" to "007".
 */
#[YamlValue('Pad')]
final readonly class Pad implements ValueTransformer
{
    public function __construct(
        private int $length,
        private string|ValueProvider $with = ' ',
        private PadSide $side = PadSide::Right,
    ) {
    }

    public function __invoke(string $value, Context $context): string
    {
        $with = ValueResolver::text($this->with, $context);

        return StringUtility::multibyteStringPad($value, $this->length, $with, match ($this->side) {
            PadSide::Left => STR_PAD_LEFT,
            PadSide::Right => STR_PAD_RIGHT,
            PadSide::Both => STR_PAD_BOTH,
        });
    }
}
