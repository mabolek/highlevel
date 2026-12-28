<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Registry;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

final readonly class ExtensionSettings
{
    public function __construct(
        private ExtensionConfiguration $extensionConfiguration,
    ) {
    }

    public function get(string $extensionKey, string $setting): string
    {
        $fromEnvironment = getenv(strtoupper('HIGHLEVEL_' . $extensionKey . '_' . $setting));

        if ($fromEnvironment !== false) {
            return $fromEnvironment;
        }

        return (string)$this->extensionConfiguration->get($extensionKey, $setting);
    }
}
