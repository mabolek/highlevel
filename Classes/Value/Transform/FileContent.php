<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Resource\File;

/**
 * Reads what is in a file.
 */
#[YamlValue('FileContent')]
final readonly class FileContent implements ValueTransformer
{
    public function __invoke(File $value): string
    {
        return $value->getContents();
    }
}
