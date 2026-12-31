<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration;

/**
 * An attribute that turns an invokable class into an integration.
 */
interface IntegrationAttribute
{
    /**
     * @return array<string, mixed> What Registry has about the integration. Must contain "label" and "fileExtensions".
     */
    public function toArray(): array;
}
