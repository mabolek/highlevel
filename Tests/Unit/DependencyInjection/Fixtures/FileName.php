<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection\Fixtures;

use TYPO3\CMS\Core\Resource\File;

final readonly class FileName
{
    public function __invoke(File $file): string
    {
        return $file->getName();
    }
}
