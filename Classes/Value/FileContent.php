<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Backend\FileResolver;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;

#[YamlObject('FileContent')]
final readonly class FileContent implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private FileResolver $fileResolver,
    ) {
    }

    public function resolve(Context $context): string
    {
        return $this->fileResolver->resolve($context)->getContents();
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->fileResolver->resolve($context)->getSha1();
    }
}
