<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\Field\FieldIntegration;

/**
 * Texts above backend form fields: #[FieldInformation], or "!FieldInformation" in YAML.
 */
final class FieldInformationIntegration extends FieldIntegration
{
    protected function getAttributeClasses(): array
    {
        return [FieldInformation::class];
    }

    protected function getRegistryClass(): string
    {
        return FieldInformationRegistry::class;
    }
}
