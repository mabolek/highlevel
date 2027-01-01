<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\Field\FieldIntegration;
use Mabolek\Highlevel\Value\Source\Input;
use Mabolek\Highlevel\Value\Transform\SaveFile;

/**
 * Texts above backend form fields: #[FieldInformation], or "!FieldInformation" in YAML.
 */
final class FieldInformationIntegration extends FieldIntegration
{
    protected function getAttributeClasses(): array
    {
        return [FieldInformation::class];
    }

    protected function getUnavailableValues(string $attributeClass): array
    {
        return [Input::class, SaveFile::class];
    }

    protected function getRegistryClass(): string
    {
        return FieldInformationRegistry::class;
    }
}
