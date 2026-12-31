<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Settings\ExtensionSettings;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Turns the targets of an integration into the table and field names that exist in TCA.
 */
final readonly class FieldTargets
{
    public function __construct(
        private ExtensionSettings $settings,
    ) {
    }

    /**
     * @return iterable<array{string, string}> Table and field name
     * @throws \InvalidArgumentException
     */
    public function resolve(array $configuration, array $tca): iterable
    {
        $targets = $configuration['setting'] === []
            ? $configuration['targets']
            : GeneralUtility::trimExplode(',', $this->settings->get(...$configuration['setting']), true);

        foreach ($targets as $target) {
            if (preg_match('/^(\w+|\*)\.(\w+|\*)$/', $target, $matches) !== 1) {
                throw new \InvalidArgumentException(
                    '"' . $configuration['label'] . '" expects "table.field" targets, got "' . $target . '".',
                    1767267801
                );
            }

            $tables = $matches[1] === '*' ? array_keys($tca) : [$matches[1]];

            foreach ($tables as $table) {
                yield from $this->resolveFields(
                    $table,
                    $matches[2],
                    $matches[1] === '*' || $matches[2] === '*',
                    $tca[$table]['columns'] ?? []
                );
            }
        }
    }

    /**
     * @return iterable<array{string, string}>
     */
    private function resolveFields(string $table, string $pattern, bool $onlyPlainText, array $columns): iterable
    {
        foreach ($pattern === '*' ? array_keys($columns) : [$pattern] as $field) {
            if (!isset($columns[$field]) || ($onlyPlainText && !$this->isPlainText($columns[$field]['config'] ?? []))) {
                continue;
            }

            yield [$table, $field];
        }
    }

    private function isPlainText(array $config): bool
    {
        return in_array($config['type'] ?? '', ['input', 'text'], true)
            && !($config['readOnly'] ?? false)
            && !($config['enableRichtext'] ?? false);
    }
}
