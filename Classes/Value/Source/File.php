<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\FileResolver;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Resource\File as FileResource;

/**
 * The file that the metadata or reference record belongs to. This is the file itself, with its name and its folder. Use
 * FileContent to get what is in it.
 */
#[YamlValue('File')]
final readonly class File implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private FileResolver $fileResolver,
    ) {
    }

    public function resolve(Context $context): FileResource
    {
        return $this->fileResolver->resolve($context);
    }

    public function getCacheKeyPart(Context $context): string
    {
        $file = $this->fileResolver->resolve($context);

        return $file->getCombinedIdentifier() . ':' . $file->getSha1();
    }
}
