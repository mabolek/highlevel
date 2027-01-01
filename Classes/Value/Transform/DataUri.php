<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Resource\File;

/**
 * Turns a file or its content into an address that contains everything, such as "data:image/png;base64,…".
 */
#[YamlValue('DataUri')]
final readonly class DataUri implements ValueTransformer
{
    public function __invoke(string|File $value): string
    {
        $content = $value instanceof File ? $value->getContents() : $value;
        $mimeType = (string)(new \finfo(FILEINFO_MIME_TYPE))->buffer($content);

        return 'data:' . $mimeType . ';base64,' . base64_encode($content);
    }
}
