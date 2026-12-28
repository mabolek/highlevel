<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

use TYPO3\CMS\Core\Utility\ArrayUtility;

final readonly class JsonResult
{
    public function __construct(
        private array $data,
    ) {
    }

    public function find(string $path): mixed
    {
        return ArrayUtility::isValidPath($this->data, $path, '.')
            ? ArrayUtility::getValueByPath($this->data, $path, '.')
            : null;
    }

    /**
     * Returns the value at a dot-delimited path, or the whole response if the path is empty.
     *
     * @throws \RuntimeException
     */
    public function get(string $path = ''): mixed
    {
        if ($path === '') {
            return $this->data;
        }

        return $this->find($path) ?? throw new \RuntimeException(
            'The response has nothing at "' . $path . '".',
            1767267810
        );
    }

    public function string(string $path): string
    {
        $value = $this->find($path);

        if (!is_scalar($value)) {
            throw new \RuntimeException('The response has no text at "' . $path . '".', 1767267809);
        }

        return (string)$value;
    }
}
