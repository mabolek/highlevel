<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Integration\Field\FieldIntegration;
use Mabolek\Highlevel\Value\Source\FieldValue;
use Mabolek\Highlevel\Value\Source\FileContent;
use Mabolek\Highlevel\Value\Source\RecordField;

/**
 * Buttons in lists and context menus: #[MediaButton], #[FolderButton], and #[RecordButton], or tags with the same names
 * in YAML.
 */
final class ButtonIntegration extends FieldIntegration
{
    protected function getAttributeClasses(): array
    {
        return [MediaButton::class, FolderButton::class, RecordButton::class];
    }

    protected function getUnavailableValues(string $attributeClass): array
    {
        return $attributeClass === FolderButton::class
            ? [FieldValue::class, FileContent::class, RecordField::class]
            : [];
    }

    protected function getRegistryClass(): string
    {
        return ButtonRegistry::class;
    }
}
