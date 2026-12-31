<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Integration\Field\FieldIntegration;

/**
 * Buttons in lists and context menus: #[MediaButton] and #[RecordButton], or tags with the same names in
 * YAML.
 */
final class ButtonIntegration extends FieldIntegration
{
    protected function getAttributeClasses(): array
    {
        return [MediaButton::class, RecordButton::class];
    }

    protected function getRegistryClass(): string
    {
        return ButtonRegistry::class;
    }
}
