<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Turns a number of bytes into a readable size, such as "1.50 Mi".
 */
#[YamlValue('Bytes')]
final readonly class Bytes extends TextTransform
{
    /**
     * @param string $labels "iec" for Ki and Mi, "si" for k and M, or your own, separated by "|"
     * @param int $base Only for your own labels: 1024 or 1000
     */
    public function __construct(
        string|ValueProvider $value,
        private string $labels = 'iec',
        private int $base = 1024,
        private ?int $decimals = null,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return GeneralUtility::formatSize((int)$value, $this->labels, $this->base, $this->decimals);
    }
}
