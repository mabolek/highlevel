<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Callback;

use Mabolek\Highlevel\Instruction\InstructionRuntimeException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Fetches a configuration value from an environment variable or the extension configuration.
 *
 * Environment variable names are the instruction prefixed with "HIGHLEVEL_EXTENSIONKEY_" where "EXTENSIONKEY" is the
 * key of the extension the instruction belongs to. All uppercased.
 */
class ConfigurationValueCallback extends GenericToStringCallback
{
    public function __construct(
        private readonly string $key,
        private readonly string $defaultValue = ''
    ) {}

    public function __invoke(): string
    {
        $packageKey = $this->getInstruction()->getContext()->getPackage()->getPackageKey();
        $envKey = 'HIGHLEVEL_' . strtoupper($packageKey . '_' . $this->key);

        $env = getenv();
        $extensionConfig = (new ExtensionConfiguration())->get($packageKey);

        if (!is_array($extensionConfig)) {
            $extensionConfig = [];
        }

        $value = $env[$envKey]
            ?? $extensionConfig[$this->key]
            ?? $this->defaultValue;

        if (!is_string($value)) {
            throw new \UnexpectedValueException(
                'Configuration value for key "' . $this->key . '" did not return a string.',
                1769096957874
            );
        }

        return $value;
    }

}
