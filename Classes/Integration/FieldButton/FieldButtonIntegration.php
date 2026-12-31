<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Integration\Field\FieldIntegration;

/**
 * Buttons next to backend form fields: #[FieldButton], or "!FieldButton" in YAML.
 */
final class FieldButtonIntegration extends FieldIntegration
{
    protected function getAttributeClasses(): array
    {
        return [FieldButton::class];
    }

    protected function getRegistryClass(): string
    {
        return FieldButtonRegistry::class;
    }
}
