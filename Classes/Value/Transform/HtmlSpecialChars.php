<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Escapes a text for HTML.
 */
#[YamlValue('HtmlSpecialChars')]
final readonly class HtmlSpecialChars extends TextTransform
{
    /**
     * @param bool $preserveEntities Whether "&amp;" stays as it is instead of becoming "&amp;amp;"
     */
    public function __construct(
        string|ValueProvider $value,
        private bool $preserveEntities = false,
    ) {
        parent::__construct($value);
    }

    protected function transform(string $value, Context $context): string
    {
        return htmlspecialchars($value, double_encode: !$this->preserveEntities);
    }
}
