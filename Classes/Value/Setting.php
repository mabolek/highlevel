<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Registry\ExtensionSettings;

#[YamlObject('Setting')]
final readonly class Setting implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private ExtensionSettings $settings,
        private string $extension,
        private string $name,
    ) {
    }

    public function resolve(Context $context): string
    {
        return $this->settings->get($this->extension, $this->name);
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
