<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Escapes a text for HTML.
 */
#[YamlValue('HtmlSpecialChars')]
final readonly class HtmlSpecialChars implements ValueTransformer
{
    /**
     * @param bool $preserveEntities Whether "&amp;" stays as it is instead of becoming "&amp;amp;"
     */
    public function __construct(
        private bool $preserveEntities = false,
    ) {
    }

    public function __invoke(string $value): string
    {
        return htmlspecialchars($value, double_encode: !$this->preserveEntities);
    }
}
