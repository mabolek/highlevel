<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Data;

use Mabolek\Highlevel\Localization\LocalizedException;
use TYPO3\CMS\Core\Utility\ArrayUtility;

/**
 * An array with any number of levels. Paths have dots between the levels, such as "data.events.0.name".
 */
final readonly class NestedArray
{
    public function __construct(
        private array $data,
    ) {
    }

    /**
     * Whether there is something at a dot-delimited path, even if it is null
     */
    public function has(string $path): bool
    {
        return ArrayUtility::isValidPath($this->data, $path, '.');
    }

    public function find(string $path): mixed
    {
        return $this->has($path)
            ? ArrayUtility::getValueByPath($this->data, $path, '.')
            : null;
    }

    /**
     * Returns the value at a dot-delimited path, or the whole array if the path is empty.
     *
     * @throws LocalizedException
     */
    public function get(string $path = ''): mixed
    {
        if ($path === '') {
            return $this->data;
        }

        return $this->find($path) ?? throw new LocalizedException(
            'There is nothing at "%s".',
            1767267810,
            [$path]
        );
    }

    public function string(string $path): string
    {
        $value = $this->find($path);

        if (!is_scalar($value)) {
            throw new LocalizedException(
                'There is no text at "%s".',
                1767267809,
                [$path]
            );
        }

        return (string)$value;
    }
}
