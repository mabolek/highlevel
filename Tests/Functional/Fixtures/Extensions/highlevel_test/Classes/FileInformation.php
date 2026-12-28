<?php

declare(strict_types=1);

namespace Mabolek\HighlevelTest;

use Mabolek\Highlevel\Attribute\ExtensionSetting;
use Mabolek\Highlevel\Attribute\FieldButton;
use Mabolek\Highlevel\Context\FieldContext;
use TYPO3\CMS\Core\Resource\File;

#[FieldButton(['sys_file_metadata.alternative', 'sys_file_reference.alternative'], label: 'File Information')]
final readonly class FileInformation
{
    public function __construct(
        #[ExtensionSetting('highlevel_test', 'apiKey')]
        private string $apiKey,
    ) {
    }

    public function __invoke(File $file, FieldContext $context, string $value): string
    {
        return implode('|', [$file->getName(), $context->table, $context->uid, $value, $this->apiKey]);
    }
}
