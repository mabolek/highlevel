<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Context\FolderContext;
use Mabolek\Highlevel\File\FileWriter;
use Mabolek\Highlevel\Integration\Button\FolderButton;
use TYPO3\CMS\Core\Resource\File;

#[FolderButton(
    label: 'Add Chart',
    fields: ['percent' => ['label' => 'Percent', 'type' => 'number', 'default' => 50]],
)]
final readonly class AddChart
{
    public function __construct(
        private FileWriter $fileWriter,
    ) {
    }

    public function __invoke(FolderContext $context): File
    {
        $width = min(100, max(0, $context->getInput()['percent']));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 10">'
            . '<rect width="100" height="10" fill="#ddd"/><rect width="' . $width . '" height="10" fill="#f49700"/></svg>';

        return $this->fileWriter->write($svg, 'chart ' . $width, $context->getFolder());
    }
}
