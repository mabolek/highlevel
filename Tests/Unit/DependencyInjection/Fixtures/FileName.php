<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use Mabolek\Highlevel\Value\ValueTransformer;
use TYPO3\CMS\Core\Resource\File;

final readonly class FileName implements ValueTransformer
{
    public function __invoke(File $file): string
    {
        return $file->getName();
    }
}
